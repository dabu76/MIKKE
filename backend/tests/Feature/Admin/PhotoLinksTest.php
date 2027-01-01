<?php

namespace Tests\Feature\Admin;

use App\Models\Media;
use App\Models\Organization;
use App\Support\MediaStore;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Api\PublicApiTestCase;
use Tests\Support\TestImage;

class PhotoLinksTest extends PublicApiTestCase
{
    public function test_exports_photo_urls_and_imports_them_as_link_only_photos(): void
    {
        Storage::fake('public');
        $place = $this->place(['name' => '今宮戎神社']);
        $store = app(MediaStore::class);
        $meta = ['organization_id' => Organization::query()->orderBy('id')->value('id'), 'attribution' => 'Yanajin33 / Wikimedia Commons', 'license_name' => 'CC BY-SA 3.0'];
        // URL が記録されていない古い写真（Commons に問い合わせる）と、Commons 以外の写真（書き出さない）。
        $store->attach($place, $store->store(TestImage::png(), 'png', $meta + ['source_url' => 'https://commons.wikimedia.org/wiki/File:Imamiya_Torii.jpg']));
        $store->attach($place, $store->store(TestImage::png(), 'png', $meta + ['source_url' => 'https://www.flickr.com/photos/x/1']));

        Http::fake(['commons.wikimedia.org/*' => Http::response(['query' => ['pages' => [
            ['imageinfo' => [['url' => 'https://upload.wikimedia.org/full.jpg', 'thumburl' => 'https://upload.wikimedia.org/thumb/1280.jpg']]],
        ]]])]);

        $file = tempnam(sys_get_temp_dir(), 'links');
        $this->artisan('mikke:export-photo-links', ['file' => $file])
            ->expectsOutputToContain('No image URL (photo not exported): 今宮戎神社')
            ->expectsOutput('Exported 1 photo(s).')
            ->assertSuccessful();
        $this->assertSame('https://upload.wikimedia.org/thumb/1280.jpg', $place->media()->first()->remote_url);

        // 本番を想定して写真を外してから取り込む。2回目は何も増えない。
        $place->media()->detach();
        $this->artisan('mikke:import-photo-links', ['file' => $file])->expectsOutput('Photos added: 1, already there: 0.')->assertSuccessful();
        $this->artisan('mikke:import-photo-links', ['file' => $file])->expectsOutput('Photos added: 0, already there: 1.')->assertSuccessful();

        $media = $place->media()->sole();
        $this->assertSame(Media::REMOTE_DISK, $media->storage_disk);
        $this->getJson("/api/v1/places/{$place->public_id}")
            ->assertOk()
            ->assertJsonPath('data.photos.0.url', 'https://upload.wikimedia.org/thumb/1280.jpg')
            ->assertJsonPath('data.photos.0.attribution', 'Yanajin33 / Wikimedia Commons');
        unlink($file);
    }
}
