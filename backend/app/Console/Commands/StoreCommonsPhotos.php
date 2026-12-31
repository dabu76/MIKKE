<?php

namespace App\Console\Commands;

use App\Models\CandidatePhoto;
use App\Models\Organization;
use App\Support\MediaStore;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * 使ってよいと確かめた Commons の写真をファイルとして保存し、候補と同じ場所（places）にも付ける。
 * Commons の写真は撮影者・ライセンスを表示すれば保存して使える。
 * 例: php artisan mikke:store-commons-photos
 */
class StoreCommonsPhotos extends Command
{
    protected $signature = 'mikke:store-commons-photos';

    protected $description = 'Download usable Wikimedia Commons photos and attach them to matched places';

    public function handle(MediaStore $store): int
    {
        $organization = Organization::query()->orderBy('id')->first();
        if ($organization === null) {
            $this->error('No organization. Run mikke:create-admin first.');

            return self::FAILURE;
        }

        $stored = 0;
        $attached = 0;
        $failed = 0;

        $photos = CandidatePhoto::query()->where('status', 'ok')->whereNotNull('thumb_url')->with('candidate.place')->get();
        foreach ($photos as $photo) {
            try {
                if ($photo->media_id === null) {
                    $response = Http::withHeaders(['User-Agent' => 'MIKKE/0.1 (https://github.com/dabu76/MIKKE)'])
                        ->timeout(60)->retry(2, 2000)->get($photo->thumb_url)->throw();
                    $extension = match ($response->header('Content-Type')) {
                        'image/png' => 'png',
                        'image/webp' => 'webp',
                        default => 'jpg',
                    };
                    $media = $store->store($response->body(), $extension, [
                        'organization_id' => $organization->id,
                        'attribution' => ($photo->artist ?: 'Unknown').' / Wikimedia Commons',
                        'license_name' => $photo->license,
                        'license_url' => $photo->license_url,
                        'source_url' => $photo->page_url,
                        'alt' => $photo->candidate->name,
                    ], 'commons');
                    $photo->update(['media_id' => $media->id]);
                    $stored++;
                }

                // 同じ場所と結び付いている候補なら、その場所にも写真を付ける。
                if ($photo->candidate->place !== null && $photo->media_id !== null) {
                    $before = $photo->candidate->place->media()->count();
                    $store->attach($photo->candidate->place, $photo->media()->first());
                    $attached += $photo->candidate->place->media()->count() - $before;
                }
            } catch (Throwable $e) {
                $failed++;
                $this->warn("{$photo->file_title}: {$e->getMessage()}");
            }
        }

        $this->info("Stored {$stored} photos, attached {$attached} to places, {$failed} failed.");

        return self::SUCCESS;
    }
}
