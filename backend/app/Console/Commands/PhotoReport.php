<?php

namespace App\Console\Commands;

use App\Models\Media;
use App\Models\Place;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * 公開中の場所ごとに、いまの写真（撮影者・ライセンス・出典）を一覧にする。写真が正しい場所のものかを人が確かめるため。
 * 例: php artisan mikke:photo-report
 */
class PhotoReport extends Command
{
    protected $signature = 'mikke:photo-report {--check : Also ask Wikimedia Commons for each photo\'s categories and how far from the place it was taken}';

    protected $description = 'List published places with their photos (author, license, source) for review';

    public function handle(): int
    {
        $places = Place::query()->published()->with('media')->orderBy('name')->get();
        foreach ($places as $place) {
            if ($place->media->isEmpty()) {
                $this->line("{$place->name}\t(no photo)");

                continue;
            }
            foreach ($place->media as $media) {
                /** @var Media $media */
                $line = [$place->name, $media->attribution_text, $media->license_name, $media->source_url ?? '-'];
                if ($this->option('check')) {
                    $line[] = $this->check($place, (string) $media->source_url);
                }
                $this->line(implode("\t", $line));
            }
        }
        $with = $places->filter(fn (Place $place): bool => $place->media->isNotEmpty())->count();
        $this->info("Places: {$places->count()}, with photos: {$with}, without: ".($places->count() - $with).'.');

        return self::SUCCESS;
    }

    /** Commons の写真なら、分類（先頭5つ）と撮影位置までの距離を返す。 */
    private function check(Place $place, string $url): string
    {
        $query = match (true) {
            (bool) preg_match('/curid=(\d+)/', $url, $m) => ['pageids' => $m[1]],
            (bool) preg_match('~/wiki/(File:[^?#]+)~', $url, $m) => ['titles' => urldecode(str_replace('_', ' ', $m[1]))],
            default => null,
        };
        if ($query === null) {
            return 'check: not a Commons photo';
        }

        try {
            $page = Http::withHeaders(['User-Agent' => 'MIKKE/0.1 (https://github.com/dabu76/MIKKE)'])->timeout(30)
                ->get('https://commons.wikimedia.org/w/api.php', [
                    'action' => 'query', 'format' => 'json', 'formatversion' => 2,
                    'prop' => 'categories|coordinates', 'cllimit' => 20, 'clshow' => '!hidden', ...$query,
                ])->throw()->json('query.pages.0') ?? [];
        } catch (Throwable $e) {
            return 'check failed: '.$e->getMessage();
        }

        if (! isset($page['title']) || isset($page['missing'])) {
            return 'check: not found on Commons';
        }

        $categories = collect($page['categories'] ?? [])->pluck('title')->map(fn ($t) => str_replace('Category:', '', $t))->take(5)->implode(' | ');
        $coord = $page['coordinates'][0] ?? null;
        $distance = $coord === null ? 'no location' : round($this->distance($place, (float) $coord['lat'], (float) $coord['lon'])).'m';

        return "[{$page['title']}] {$distance} / {$categories}";
    }

    private function distance(Place $place, float $lat, float $lng): float
    {
        $rad = M_PI / 180;
        $dLat = ($lat - $place->location->latitude) * $rad;
        $dLng = ($lng - $place->location->longitude) * $rad;
        $a = sin($dLat / 2) ** 2 + cos($place->location->latitude * $rad) * cos($lat * $rad) * sin($dLng / 2) ** 2;

        return 6371000 * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }
}
