<?php

namespace App\Console\Commands;

use App\Models\Media;
use App\Models\Place;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * この PC の写真を「元の画像 URL＋撮影者・ライセンス」の一覧にして JSON に書き出す。
 * 本番（Supabase）ではファイルを置かずにこの URL を表示する（mikke:import-photo-links で取り込む）。
 * URL が記録されていない Commons の写真は、Commons に問い合わせて URL を埋める。
 */
class ExportPhotoLinks extends Command
{
    protected $signature = 'mikke:export-photo-links {file : JSON file to write}';

    protected $description = 'Write each place photo as an image URL with its credits, for the production database';

    public function handle(): int
    {
        $rows = [];
        $skipped = [];
        $places = Place::query()->published()->with('media')->orderBy('name')->get();
        foreach ($places as $place) {
            foreach ($place->media as $media) {
                /** @var Media $media */
                $url = $media->remote_url ?: $this->commonsImageUrl((string) $media->source_url);
                if ($url === null) {
                    $skipped[] = $place->name;

                    continue;
                }
                if (! $media->isRemote() && $media->remote_url !== $url) {
                    $media->update(['remote_url' => $url]);
                }
                $rows[] = [
                    'place' => $place->name,
                    'sort_order' => (int) $media->pivot->sort_order,
                    'url' => $url,
                    'mime_type' => $media->mime_type,
                    'width' => $media->width,
                    'height' => $media->height,
                    'alt' => $media->alt_text,
                    'license_name' => $media->license_name,
                    'license_url' => $media->license_url,
                    'attribution' => $media->attribution_text,
                    'source_url' => $media->source_url,
                ];
            }
        }

        file_put_contents($this->argument('file'), json_encode($rows, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        if ($skipped !== []) {
            $this->warn('No image URL (photo not exported): '.implode('、', $skipped));
        }
        $this->info('Exported '.count($rows).' photo(s).');

        return self::SUCCESS;
    }

    /** Commons の写真ページ（curid か File:）から、幅 1280 の画像 URL を得る。 */
    private function commonsImageUrl(string $page): ?string
    {
        $query = match (true) {
            (bool) preg_match('/commons\.wikimedia\.org.*curid=(\d+)/', $page, $m) => ['pageids' => $m[1]],
            (bool) preg_match('~commons\.wikimedia\.org/wiki/(File:[^?#]+)~', $page, $m) => ['titles' => urldecode(str_replace('_', ' ', $m[1]))],
            default => null,
        };
        if ($query === null) {
            return null;
        }

        try {
            $info = Http::withHeaders(['User-Agent' => 'MIKKE/0.1 (https://github.com/dabu76/MIKKE)'])->timeout(30)
                ->get('https://commons.wikimedia.org/w/api.php', [
                    'action' => 'query', 'format' => 'json', 'formatversion' => 2,
                    'prop' => 'imageinfo', 'iiprop' => 'url', 'iiurlwidth' => 1280, ...$query,
                ])->throw()->json('query.pages.0.imageinfo.0');
        } catch (Throwable $e) {
            $this->warn("{$page}: {$e->getMessage()}");

            return null;
        }

        return $info['thumburl'] ?? $info['url'] ?? null;
    }
}
