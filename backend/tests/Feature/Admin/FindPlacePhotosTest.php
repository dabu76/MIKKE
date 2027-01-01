<?php

namespace Tests\Feature\Admin;

use App\Support\GeoPoint;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Api\PublicApiTestCase;
use Tests\Support\TestImage;

class FindPlacePhotosTest extends PublicApiTestCase
{
    private function info(string $title, string $license = 'CC BY-SA 4.0', int $width = 2000): array
    {
        return ['title' => $title, 'imageinfo' => [[
            'url' => 'https://upload.wikimedia.org/full.jpg',
            'thumburl' => 'https://upload.wikimedia.org/thumb.jpg',
            'descriptionurl' => 'https://commons.wikimedia.org/wiki/'.$title,
            'mime' => 'image/jpeg', 'width' => $width, 'height' => 1200,
            'extmetadata' => [
                'LicenseShortName' => ['value' => $license],
                'LicenseUrl' => ['value' => 'https://creativecommons.org/licenses/by-sa/4.0'],
                'Artist' => ['value' => '<a href="x">Hanako</a>'],
            ],
        ]]];
    }

    public function test_finds_photos_from_wikidata_then_commons_nearby(): void
    {
        Storage::fake('public');
        $wikidataPlace = $this->place(['name' => '通天閣 本館']);
        $commonsPlace = $this->place(['name' => '今宮戎神社', 'location' => new GeoPoint(34.6530, 135.4980)]);
        $noPhoto = $this->place(['name' => '名もない公園']);
        $searchPlace = $this->place(['name' => '空堀商店街', 'location' => new GeoPoint(34.6760, 135.5170)]);
        $categoryPlace = $this->place(['name' => '大丸心斎橋店', 'location' => new GeoPoint(34.6740, 135.5010)]);

        Http::fake(function (Request $request) {
            $url = urldecode($request->url());

            return match (true) {
                str_contains($url, 'upload.wikimedia.org') => Http::response(TestImage::png(), 200, ['Content-Type' => 'image/jpeg']),
                str_contains($url, 'wbsearchentities') && str_contains($url, '通天閣') => Http::response(['search' => [['id' => 'Q1'], ['id' => 'Q2']]]),
                str_contains($url, 'wbsearchentities') && str_contains($url, '大丸心斎橋店') => Http::response(['search' => [['id' => 'Q3']]]),
                str_contains($url, 'wbsearchentities') => Http::response(['search' => []]),
                str_contains($url, 'ids=Q3') => Http::response(['entities' => ['Q3' => ['claims' => [
                    'P625' => [['mainsnak' => ['datavalue' => ['value' => ['latitude' => 34.6742, 'longitude' => 135.5012]]]]],
                    'P373' => [['mainsnak' => ['datavalue' => ['value' => 'Daimaru Shinsaibashi']]]],
                ]]]]),
                str_contains($url, 'gcmtitle=Category:Daimaru Shinsaibashi') => Http::response(['query' => ['pages' => [
                    $this->info('File:Daimaru small.jpg', 'CC BY 4.0', 800),
                    $this->info('File:Daimaru Shinsaibashi.jpg', 'CC BY 4.0', 3000),
                ]]]),
                str_contains($url, 'wbgetentities') => Http::response(['entities' => [
                    // 遠すぎる同名の項目は使わない。
                    'Q2' => ['claims' => [
                        'P625' => [['mainsnak' => ['datavalue' => ['value' => ['latitude' => 35.0, 'longitude' => 135.0]]]]],
                        'P18' => [['mainsnak' => ['datavalue' => ['value' => 'Far.jpg']]]],
                    ]],
                    'Q1' => ['claims' => [
                        'P625' => [['mainsnak' => ['datavalue' => ['value' => ['latitude' => 34.6672, 'longitude' => 135.5031]]]]],
                        'P18' => [['mainsnak' => ['datavalue' => ['value' => 'Tsutenkaku.jpg']]]],
                    ]],
                ]]),
                str_contains($url, 'titles=File:Tsutenkaku.jpg') => Http::response(['query' => ['pages' => [$this->info('File:Tsutenkaku.jpg')]]]),
                str_contains($url, 'geosearch') && str_contains($url, '34.653|') => Http::response(['query' => ['pages' => [
                    $this->info('File:Some other shrine.jpg'),
                    $this->info('File:今宮戎神社 small.jpg', 'CC BY 4.0', 300),
                    $this->info('File:今宮戎神社 fair.jpg', 'Fair use'),
                    $this->info('File:今宮戎神社 本殿.jpg', 'CC BY 4.0'),
                ]]]),
                str_contains($url, 'gsrsearch=空堀商店街') => Http::response(['query' => ['pages' => [
                    // 位置のない写真・遠い写真は使わない。
                    $this->info('File:No coords.jpg'),
                    [...$this->info('File:Far away.jpg'), 'coordinates' => [['lat' => 35.0, 'lon' => 135.0]]],
                    [...$this->info('File:Karahori shotengai.jpg'), 'coordinates' => [['lat' => 34.6762, 'lon' => 135.5172]]],
                ]]]),
                default => Http::response(['query' => ['pages' => []]]),
            };
        });

        $this->artisan('mikke:find-place-photos')
            ->expectsOutput('Places checked: 5, photos saved: 4, not found: 1.')
            ->assertSuccessful();

        $photo = $wikidataPlace->media()->sole();
        $this->assertSame(['Hanako / Wikimedia Commons', 'CC BY-SA 4.0', 'https://commons.wikimedia.org/wiki/File:Tsutenkaku.jpg'],
            [$photo->attribution_text, $photo->license_name, $photo->source_url]);
        Storage::disk('public')->assertExists($photo->storage_path);
        $this->assertSame('https://commons.wikimedia.org/wiki/File:今宮戎神社 本殿.jpg', $commonsPlace->media()->sole()->source_url);
        $this->assertSame(0, $noPhoto->media()->count());
        $this->assertSame('https://commons.wikimedia.org/wiki/File:Daimaru Shinsaibashi.jpg', $categoryPlace->media()->sole()->source_url);
        $this->assertSame('https://commons.wikimedia.org/wiki/File:Karahori shotengai.jpg', $searchPlace->media()->sole()->source_url);

        // 2回目は写真のある場所を飛ばす。
        $this->artisan('mikke:find-place-photos')->expectsOutput('Places checked: 1, photos saved: 0, not found: 1.');
    }

    public function test_falls_back_to_openverse_when_the_title_or_tags_name_the_place(): void
    {
        Storage::fake('public');
        $street = $this->place(['name' => '立花通り（オレンジストリート）']);
        $short = $this->place(['name' => '観音寺']);

        Http::fake(function (Request $request) {
            $url = urldecode($request->url());

            return match (true) {
                str_contains($url, 'upload.example.org') => Http::response(TestImage::png(), 200, ['Content-Type' => 'image/jpeg']),
                str_contains($url, 'api.openverse.org') && str_contains($url, 'q=立花通り') => Http::response(['results' => [
                    // 名前が入っていない写真・小さい写真・NC は使わない（NC は検索条件で除外される）。
                    ['title' => 'Some street', 'url' => 'https://upload.example.org/a.jpg', 'width' => 2000, 'height' => 1000, 'license' => 'by', 'license_version' => '2.0', 'tags' => []],
                    ['title' => '立花通り small', 'url' => 'https://upload.example.org/b.jpg', 'width' => 400, 'height' => 300, 'license' => 'by', 'license_version' => '2.0', 'tags' => []],
                    ['title' => 'Horie evening', 'url' => 'https://upload.example.org/c.jpg', 'width' => 1600, 'height' => 1000,
                        'license' => 'by-sa', 'license_version' => '2.0', 'license_url' => 'https://creativecommons.org/licenses/by-sa/2.0/',
                        'creator' => 'Taro', 'source' => 'flickr', 'foreign_landing_url' => 'https://www.flickr.com/photos/x/1',
                        'tags' => [['name' => '立花通り'], ['name' => 'osaka']]],
                ]]),
                str_contains($url, 'api.openverse.org') => Http::response(['results' => []]),
                str_contains($url, 'wbsearchentities') => Http::response(['search' => []]),
                default => Http::response(['query' => ['pages' => []]]),
            };
        });

        // 「観音寺」のような短い名前では Openverse を使わない。
        $this->artisan('mikke:find-place-photos')->expectsOutput('Places checked: 2, photos saved: 1, not found: 1.')->assertSuccessful();
        $this->assertSame(0, $short->media()->count());

        $photo = $street->media()->sole();
        $this->assertSame(['Taro / Flickr', 'CC BY-SA 2.0', 'https://www.flickr.com/photos/x/1'],
            [$photo->attribution_text, $photo->license_name, $photo->source_url]);

        $this->artisan('mikke:photo-report')
            ->expectsOutputToContain('Taro / Flickr')
            ->expectsOutput('Places: 2, with photos: 1, without: 1.')
            ->assertSuccessful();
        $this->artisan('mikke:photo-report', ['--check' => true])
            ->expectsOutputToContain('check: not a Commons photo')
            ->assertSuccessful();

        $this->artisan('mikke:remove-place-photos', ['place' => '立花通り（オレンジストリート）', '--source' => 'flickr.com/photos/x/1'])
            ->expectsOutput('Removed 1 photo(s) from 立花通り（オレンジストリート）.')
            ->assertSuccessful();
        $this->assertSame(0, $street->media()->count());
    }
}
