<?php

namespace App\Console\Commands;

use App\Models\Organization;
use App\Models\Place;
use App\Support\MediaStore;
use Illuminate\Console\Command;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * 写真のない公開中の場所に、自由ライセンスの写真を探して保存する。
 * 1. Wikidata で同じ名前・1km 以内の項目を探し、その代表画像（P18）を使う（いちばん確か）。
 * 2. なければ Wikimedia Commons で、場所の近く（300m）で撮られ、ファイル名に場所の名前が入った写真を使う。
 * 3. それもなければ Commons を名前で検索し、撮影位置が場所から 500m 以内の写真を使う。
 * 4. 最後に Openverse（Flickr などの自由ライセンス写真の検索）で、題名かタグに場所の名前が入った写真を使う。
 * 撮影者・ライセンスを一緒に保存し、自由ライセンスでないものは使わない。
 * 例: php artisan mikke:find-place-photos [--limit=20] [--dry-run]
 */
class FindPlacePhotos extends Command
{
    protected $signature = 'mikke:find-place-photos
        {--limit=0 : Process at most this many places (0 = all)}
        {--dry-run : Show what would be used without saving}';

    protected $description = 'Find freely licensed photos (Wikidata / Wikimedia Commons) for places without photos';

    private const WIKIDATA = 'https://www.wikidata.org/w/api.php';

    private const COMMONS = 'https://commons.wikimedia.org/w/api.php';

    private const OPENVERSE = 'https://api.openverse.org/v1/images/';

    /** 表示してよいライセンス（LicenseShortName の先頭一致）。 */
    private const FREE = ['CC BY', 'CC-BY', 'CC0', 'Public domain', 'PD', 'GFDL', 'Attribution'];

    private const MIMES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

    /** Openverse が混み合っていると言ってきたら、その回はもう使わない。 */
    private bool $openverseAvailable = true;

    public function handle(MediaStore $store): int
    {
        $organization = Organization::query()->orderBy('id')->first();
        if ($organization === null) {
            $this->error('No organization. Run mikke:create-admin first.');

            return self::FAILURE;
        }

        $places = Place::query()->published()->whereDoesntHave('media')->orderBy('id')
            ->when((int) $this->option('limit') > 0, fn ($q) => $q->limit((int) $this->option('limit')))
            ->get();

        $found = 0;
        $missing = [];
        foreach ($places as $place) {
            try {
                $photo = null;
                foreach ($this->nameVariants($place->name) as $name) {
                    $photo ??= $this->fromWikidata($place, $name);
                }
                foreach ($this->nameVariants($place->name) as $name) {
                    $photo ??= $this->fromCommonsNearby($place, $name);
                }
                foreach ($this->nameVariants($place->name) as $name) {
                    $photo ??= $this->fromCommonsSearch($place, $name);
                }
                foreach ($this->nameVariants($place->name) as $name) {
                    $photo ??= $this->fromOpenverse($name);
                }
                if ($photo === null) {
                    $missing[] = $place->name;

                    continue;
                }

                $this->line("{$place->name} ← {$photo['title']} ({$photo['license']}, {$photo['via']})");
                if (! $this->option('dry-run')) {
                    $response = $this->http()->timeout(60)->get($photo['thumb'])->throw();
                    $media = $store->store($response->body(), self::MIMES[$photo['mime']], [
                        'organization_id' => $organization->id,
                        'attribution' => ($photo['artist'] ?: 'Unknown').' / '.($photo['site'] ?? 'Wikimedia Commons'),
                        'license_name' => $photo['license'],
                        'license_url' => $photo['license_url'],
                        'source_url' => $photo['page'],
                        'remote_url' => $photo['thumb'],
                        'alt' => $place->name,
                    ], 'commons');
                    $store->attach($place, $media);
                }
                $found++;
            } catch (Throwable $e) {
                $missing[] = $place->name;
                $this->warn("{$place->name}: {$e->getMessage()}");
            }
        }

        if ($missing !== []) {
            $this->line('No photo: '.implode('、', $missing));
        }
        $this->info(sprintf('Places checked: %d, photos %s: %d, not found: %d.',
            $places->count(), $this->option('dry-run') ? 'found' : 'saved', $found, count($missing)));

        return self::SUCCESS;
    }

    /** Wikidata で同じ名前の項目を探し、1km 以内にあるものの代表画像を使う。 */
    /**
     * 検索に使う名前の候補。「立花通り（オレンジストリート）」→ 立花通り・オレンジストリート、
     * 「あみだ池大黒 本店」→ あみだ池大黒 のように、括弧・本店などを外したものも試す。
     *
     * @return list<string>
     */
    private function nameVariants(string $name): array
    {
        $variants = [trim($name)];
        $base = trim(preg_replace('/[（(].*?[）)]/u', '', $name));
        $variants[] = $base;
        if (preg_match_all('/[（(](.+?)[）)]/u', $name, $m)) {
            array_push($variants, ...array_map('trim', $m[1]));
        }
        $variants[] = trim(preg_replace('/[\s　]*(本店|本館|店)$/u', '', $base));

        return array_values(array_unique(array_filter($variants, fn (string $v): bool => mb_strlen($v) >= 2)));
    }

    private function fromWikidata(Place $place, string $name): ?array
    {
        $ids = collect($this->http()->get(self::WIKIDATA, [
            'action' => 'wbsearchentities', 'format' => 'json', 'type' => 'item',
            'language' => 'ja', 'uselang' => 'ja', 'limit' => 7, 'search' => $name,
        ])->throw()->json('search') ?? [])->pluck('id')->filter()->all();
        if ($ids === []) {
            return null;
        }

        $entities = $this->http()->get(self::WIKIDATA, [
            'action' => 'wbgetentities', 'format' => 'json', 'props' => 'claims', 'ids' => implode('|', $ids),
        ])->throw()->json('entities') ?? [];

        // 1km 以内の項目を近い順に見て、代表画像（P18）か Commons の分類（P373）の写真を使う。
        $near = [];
        foreach ($entities as $entity) {
            $coord = $entity['claims']['P625'][0]['mainsnak']['datavalue']['value'] ?? null;
            if (! is_array($coord)) {
                continue;
            }
            $distance = $this->distance($place, (float) $coord['latitude'], (float) $coord['longitude']);
            if ($distance <= 1000) {
                $near[] = [$entity, $distance];
            }
        }
        usort($near, fn (array $a, array $b): int => $a[1] <=> $b[1]);

        foreach ($near as [$entity]) {
            $file = $entity['claims']['P18'][0]['mainsnak']['datavalue']['value'] ?? null;
            if (is_string($file)) {
                $pages = $this->commonsImages(['titles' => 'File:'.$file]);
                $photo = $pages === [] ? null : $this->usable($pages[0]);
                if ($photo !== null) {
                    return [...$photo, 'via' => 'Wikidata'];
                }
            }

            $category = $entity['claims']['P373'][0]['mainsnak']['datavalue']['value'] ?? null;
            if (is_string($category)) {
                $photo = $this->bestOf($this->commonsImages([
                    'generator' => 'categorymembers', 'gcmtype' => 'file', 'gcmlimit' => 50,
                    'gcmtitle' => 'Category:'.$category,
                ]));
                if ($photo !== null) {
                    return [...$photo, 'via' => 'Wikidata category'];
                }
            }
        }

        return null;
    }

    /** 場所の近くで撮られ、ファイル名に場所の名前が入った Commons の写真を使う。 */
    private function fromCommonsNearby(Place $place, string $name): ?array
    {
        $name = $this->normalize($name);
        if (mb_strlen($name) < 2) {
            return null;
        }

        $pages = $this->commonsImages([
            'generator' => 'geosearch', 'ggsnamespace' => 6, 'ggslimit' => 50, 'ggsradius' => 300,
            'ggscoord' => $place->location->latitude.'|'.$place->location->longitude,
        ]);

        $best = null;
        foreach ($pages as $page) {
            $title = $this->normalize(preg_replace('/^File:|\.[a-z0-9]+$/iu', '', $page['title'] ?? ''));
            if (! str_contains($title, $name)) {
                continue;
            }
            $photo = $this->usable($page);
            // 大きく、横長の写真を優先する。
            $score = $photo === null ? 0 : $photo['width'] * ($photo['width'] >= $photo['height'] ? 2 : 1);
            if ($photo !== null && ($best === null || $score > $best[1])) {
                $best = [$photo, $score];
            }
        }

        return $best === null ? null : [...$best[0], 'via' => 'Commons'];
    }

    /** Commons を名前で全文検索し、撮影位置が 500m 以内の写真だけを使う（位置のない写真は使わない）。 */
    private function fromCommonsSearch(Place $place, string $name): ?array
    {
        $pages = $this->commonsImages([
            'generator' => 'search', 'gsrnamespace' => 6, 'gsrlimit' => 30, 'gsrsearch' => $name,
            'prop' => 'imageinfo|coordinates',
        ]);

        $best = null;
        foreach ($pages as $page) {
            $coord = $page['coordinates'][0] ?? null;
            if ($coord === null || $this->distance($place, (float) $coord['lat'], (float) $coord['lon']) > 500) {
                continue;
            }
            $photo = $this->usable($page);
            $score = $photo === null ? 0 : $photo['width'] * ($photo['width'] >= $photo['height'] ? 2 : 1);
            if ($photo !== null && ($best === null || $score > $best[1])) {
                $best = [$photo, $score];
            }
        }

        return $best === null ? null : [...$best[0], 'via' => 'Commons search'];
    }

    /** Openverse で、題名かタグに場所の名前が入った自由ライセンスの写真を探す（NC・ND は使わない）。 */
    private function fromOpenverse(string $name): ?array
    {
        // 「観音寺」のような短く、よくある名前は別の場所の写真と取り違えやすいので使わない。
        $needle = $this->normalize($name);
        if (! $this->openverseAvailable || mb_strlen($needle) < 4) {
            return null;
        }

        if (! app()->runningUnitTests()) {
            usleep(1_500_000); // 匿名利用の回数制限に合わせて間をあける
        }
        $response = Http::withHeaders(['User-Agent' => 'MIKKE/0.1 (https://github.com/dabu76/MIKKE)'])->timeout(30)
            ->get(self::OPENVERSE, ['q' => $name, 'license' => 'by,by-sa,cc0,pdm', 'page_size' => 20, 'mature' => 'false']);
        if ($response->status() === 429) {
            $this->openverseAvailable = false;
            $this->warn('Openverse is busy; skipping it for the rest of this run.');

            return null;
        }
        $results = $response->throw()->json('results') ?? [];

        $best = null;
        foreach ($results as $item) {
            $text = $this->normalize(($item['title'] ?? '').' '.implode(' ', array_column($item['tags'] ?? [], 'name')));
            $ext = match (strtolower(pathinfo(parse_url($item['url'] ?? '', PHP_URL_PATH) ?? '', PATHINFO_EXTENSION))) {
                'jpg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp', default => null,
            };
            if (! str_contains($text, $needle) || $ext === null || ($item['width'] ?? 0) < 640) {
                continue;
            }
            $license = strtoupper($item['license'] ?? '');
            $photo = [
                'title' => $item['title'] ?: $name,
                'thumb' => $item['url'],
                'page' => $item['foreign_landing_url'] ?? null,
                'mime' => $ext,
                'width' => (int) $item['width'],
                'height' => (int) ($item['height'] ?? 0),
                'license' => in_array($license, ['CC0', 'PDM'], true) ? ($license === 'PDM' ? 'Public domain' : 'CC0')
                    : trim('CC '.$license.' '.($item['license_version'] ?? '')),
                'license_url' => $item['license_url'] ?? null,
                'artist' => mb_substr(trim(($item['creator'] ?? '') ?: 'Unknown'), 0, 300),
                'site' => ucfirst((string) ($item['source'] ?? 'Openverse')),
            ];
            $score = $photo['width'] * ($photo['width'] >= $photo['height'] ? 2 : 1);
            if ($best === null || $score > $best[1]) {
                $best = [$photo, $score];
            }
        }

        return $best === null ? null : [...$best[0], 'via' => 'Openverse'];
    }

    /** 使える写真のうち、大きく横長のものを1枚選ぶ。 */
    private function bestOf(array $pages): ?array
    {
        $best = null;
        foreach ($pages as $page) {
            $photo = $this->usable($page);
            $score = $photo === null ? 0 : $photo['width'] * ($photo['width'] >= $photo['height'] ? 2 : 1);
            if ($photo !== null && ($best === null || $score > $best[1])) {
                $best = [$photo, $score];
            }
        }

        return $best[0] ?? null;
    }

    /** @return list<array<string, mixed>> */
    private function commonsImages(array $query): array
    {
        $pages = $this->http()->get(self::COMMONS, [
            'action' => 'query', 'format' => 'json', 'formatversion' => 2,
            'prop' => 'imageinfo', 'iiprop' => 'url|size|mime|extmetadata', 'iiurlwidth' => 1280,
            ...$query,
        ])->throw()->json('query.pages') ?? [];

        return array_values($pages);
    }

    /** 自由ライセンスで、表示に足りる大きさの画像だけを返す。 */
    private function usable(array $page): ?array
    {
        $info = $page['imageinfo'][0] ?? null;
        if ($info === null || ! isset(self::MIMES[$info['mime'] ?? '']) || ($info['width'] ?? 0) < 640) {
            return null;
        }
        $meta = $info['extmetadata'] ?? [];
        $license = $this->plain($meta['LicenseShortName']['value'] ?? '');
        $free = collect(self::FREE)->contains(fn (string $prefix): bool => str_starts_with($license, $prefix));
        if (! $free || ($meta['NonFree']['value'] ?? '') === 'true') {
            return null;
        }

        return [
            'title' => $page['title'],
            'thumb' => $info['thumburl'] ?? $info['url'],
            'page' => $info['descriptionurl'] ?? null,
            'mime' => $info['mime'],
            'width' => (int) $info['width'],
            'height' => (int) ($info['height'] ?? 0),
            'license' => mb_substr($license, 0, 100),
            'license_url' => $meta['LicenseUrl']['value'] ?? null,
            'artist' => mb_substr($this->plain($meta['Artist']['value'] ?? ''), 0, 400),
        ];
    }

    private function http(): PendingRequest
    {
        // Wikimedia のルールに従い、連絡先のわかる User-Agent を付ける。
        return Http::withHeaders(['User-Agent' => 'MIKKE/0.1 (https://github.com/dabu76/MIKKE)'])->timeout(30)->retry(2, 2000);
    }

    private function normalize(string $text): string
    {
        return mb_strtolower(preg_replace('/[\s_・\-]+/u', '', mb_convert_kana($text, 'asKV')));
    }

    /** 2点間の距離（m）。 */
    private function distance(Place $place, float $lat, float $lng): float
    {
        $rad = M_PI / 180;
        $dLat = ($lat - $place->location->latitude) * $rad;
        $dLng = ($lng - $place->location->longitude) * $rad;
        $a = sin($dLat / 2) ** 2 + cos($place->location->latitude * $rad) * cos($lat * $rad) * sin($dLng / 2) ** 2;

        return 6371000 * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }

    private function plain(string $html): string
    {
        return trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
    }
}
