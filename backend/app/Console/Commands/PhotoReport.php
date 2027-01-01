<?php

namespace App\Console\Commands;

use App\Models\Media;
use App\Models\Place;
use Illuminate\Console\Command;

/**
 * 公開中の場所ごとに、いまの写真（撮影者・ライセンス・出典）を一覧にする。写真が正しい場所のものかを人が確かめるため。
 * 例: php artisan mikke:photo-report
 */
class PhotoReport extends Command
{
    protected $signature = 'mikke:photo-report';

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
                $this->line(implode("\t", [$place->name, $media->attribution_text, $media->license_name, $media->source_url ?? '-']));
            }
        }
        $with = $places->filter(fn (Place $place): bool => $place->media->isNotEmpty())->count();
        $this->info("Places: {$places->count()}, with photos: {$with}, without: ".($places->count() - $with).'.');

        return self::SUCCESS;
    }
}
