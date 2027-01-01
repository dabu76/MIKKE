<?php

namespace App\Console\Commands;

use App\Models\Organization;
use App\Models\Place;
use App\Support\MediaStore;
use Illuminate\Console\Command;

/**
 * mikke:export-photo-links で書き出した一覧を取り込み、場所に「URL だけの写真」を付ける（本番用）。
 * 場所は名前で探す。同じ URL の写真がすでに付いていれば何もしない（何度実行してもよい）。
 */
class ImportPhotoLinks extends Command
{
    protected $signature = 'mikke:import-photo-links {file : JSON file written by mikke:export-photo-links}';

    protected $description = 'Attach photos by image URL (no files) from an exported list';

    public function handle(MediaStore $store): int
    {
        $rows = json_decode((string) @file_get_contents($this->argument('file')), true);
        if (! is_array($rows)) {
            $this->error('Could not read the file.');

            return self::FAILURE;
        }
        $organization = Organization::query()->orderBy('id')->first();
        if ($organization === null) {
            $this->error('No organization. Run db:seed or mikke:create-admin first.');

            return self::FAILURE;
        }

        $added = 0;
        $missing = [];
        usort($rows, fn (array $a, array $b): int => $a['sort_order'] <=> $b['sort_order']);
        foreach ($rows as $row) {
            $place = Place::where('name', $row['place'])->first();
            if ($place === null) {
                $missing[] = $row['place'];

                continue;
            }
            $media = $store->storeRemote($row['url'], [
                'organization_id' => $organization->id,
                'attribution' => (string) $row['attribution'],
                'license_name' => $row['license_name'],
                'license_url' => $row['license_url'],
                'source_url' => $row['source_url'],
                'alt' => $row['alt'],
                'mime_type' => $row['mime_type'],
                'width' => $row['width'],
                'height' => $row['height'],
            ]);
            if (! $place->media()->whereKey($media->id)->exists()) {
                $store->attach($place, $media);
                $added++;
            }
        }

        if ($missing !== []) {
            $this->warn('Place not found: '.implode('、', array_unique($missing)));
        }
        $this->info("Photos added: {$added}, already there: ".(count($rows) - $added - count($missing)).'.');

        return self::SUCCESS;
    }
}
