<?php

namespace App\Console\Commands;

use App\Models\CandidatePhoto;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Wikimedia Commons から写真のURL・ライセンス・撮影者を取得する。
 * 自由ライセンスでないもの、見つからないものは表示しない状態にする。
 * 例: php artisan mikke:fetch-commons-photos [--all]
 */
class FetchCommonsPhotos extends Command
{
    protected $signature = 'mikke:fetch-commons-photos {--all : Refresh photos that were already fetched}';

    protected $description = 'Fetch license and author information for Wikimedia Commons photos';

    private const API = 'https://commons.wikimedia.org/w/api.php';

    /** 表示してよいライセンス（LicenseShortName の先頭一致）。 */
    private const FREE = ['CC BY', 'CC-BY', 'CC0', 'Public domain', 'PD', 'GFDL', 'Attribution'];

    public function handle(): int
    {
        $photos = CandidatePhoto::query()
            ->when(! $this->option('all'), fn ($q) => $q->whereNull('fetched_at'))
            ->get();

        $counts = ['ok' => 0, 'missing' => 0, 'not_free' => 0];

        foreach ($photos->chunk(40) as $chunk) {
            try {
                // Wikimedia のルールに従い、連絡先のわかる User-Agent を付ける。
                $response = Http::withHeaders(['User-Agent' => 'MIKKE/0.1 (https://github.com/dabu76/MIKKE)'])
                    ->timeout(30)->retry(2, 2000)
                    ->get(self::API, [
                        'action' => 'query',
                        'format' => 'json',
                        'formatversion' => 2,
                        'prop' => 'imageinfo',
                        'iiprop' => 'url|size|extmetadata',
                        'iiurlwidth' => 960,
                        'titles' => $chunk->pluck('file_title')->unique()->implode('|'),
                    ])->throw()->json();
            } catch (Throwable $e) {
                $this->error('Commons request failed: '.$e->getMessage());

                return self::FAILURE;
            }

            $pages = $this->pagesByTitle($response);

            foreach ($chunk as $photo) {
                $status = $this->apply($photo, $pages[$photo->file_title] ?? null);
                $counts[$status]++;
            }
        }

        $this->info(sprintf('Photos: %d ok, %d not found, %d not free.', $counts['ok'], $counts['missing'], $counts['not_free']));

        return self::SUCCESS;
    }

    /** @return array<string, array<string, mixed>> */
    private function pagesByTitle(array $response): array
    {
        $aliases = [];
        foreach (array_merge($response['query']['normalized'] ?? [], $response['query']['redirects'] ?? []) as $pair) {
            $aliases[$pair['to']][] = $pair['from'];
        }

        $pages = [];
        foreach ($response['query']['pages'] ?? [] as $page) {
            $pages[$page['title']] = $page;
            foreach ($aliases[$page['title']] ?? [] as $from) {
                $pages[$from] = $page;
                foreach ($aliases[$from] ?? [] as $original) {
                    $pages[$original] = $page;
                }
            }
        }

        return $pages;
    }

    private function apply(CandidatePhoto $photo, ?array $page): string
    {
        $info = $page['imageinfo'][0] ?? null;
        if ($info === null || ($page['missing'] ?? false)) {
            $photo->update(['status' => 'missing', 'fetched_at' => now()]);

            return 'missing';
        }

        $meta = $info['extmetadata'] ?? [];
        $license = $this->plain($meta['LicenseShortName']['value'] ?? '');
        $free = collect(self::FREE)->contains(fn (string $prefix): bool => str_starts_with($license, $prefix));
        $status = $free && ($meta['NonFree']['value'] ?? '') !== 'true' ? 'ok' : 'not_free';

        $photo->update([
            'status' => $status,
            'page_url' => $info['descriptionurl'] ?? null,
            'image_url' => $info['url'] ?? null,
            'thumb_url' => $info['thumburl'] ?? $info['url'] ?? null,
            'width' => $info['width'] ?? null,
            'height' => $info['height'] ?? null,
            'license' => mb_substr($license, 0, 100) ?: null,
            'license_url' => $meta['LicenseUrl']['value'] ?? null,
            'artist' => mb_substr($this->plain($meta['Artist']['value'] ?? ''), 0, 500) ?: null,
            'fetched_at' => now(),
        ]);

        return $status;
    }

    /** Commons のメタデータは HTML を含むため、文字だけにする。 */
    private function plain(string $html): string
    {
        return trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
    }
}
