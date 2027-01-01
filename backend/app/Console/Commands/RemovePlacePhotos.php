<?php

namespace App\Console\Commands;

use App\Models\Place;
use App\Support\MediaStore;
use Illuminate\Console\Command;

/**
 * 場所についた写真のうち、出典 URL に指定の文字列を含むものを外す（ほかで使っていなければファイルも消す）。
 * 取り違えた写真を直すときに使う。例: php artisan mikke:remove-place-photos --source=curid=78682875
 */
class RemovePlacePhotos extends Command
{
    protected $signature = 'mikke:remove-place-photos {place? : Place name (omit to look at every place)} {--source= : Only photos whose source URL contains this}';

    protected $description = 'Remove wrongly matched photos from a place';

    public function handle(MediaStore $store): int
    {
        if (! $this->argument('place') && ! $this->option('source')) {
            $this->error('Give a place name or --source.');

            return self::FAILURE;
        }
        $places = Place::query()->with('media')
            ->when($this->argument('place'), fn ($q, $name) => $q->where('name', $name))->get();
        if ($places->isEmpty()) {
            $this->error('Place not found.');

            return self::FAILURE;
        }

        foreach ($places as $place) {
            $removed = 0;
            foreach ($place->media as $media) {
                if ($this->option('source') && ! str_contains((string) $media->source_url, (string) $this->option('source'))) {
                    continue;
                }
                $store->detach($place, $media);
                $removed++;
            }
            if ($removed > 0 || $this->argument('place')) {
                $this->info("Removed {$removed} photo(s) from {$place->name}.");
            }
        }

        return self::SUCCESS;
    }
}
