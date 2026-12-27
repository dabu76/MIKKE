<?php

namespace Tests\Feature\Admin;

use App\Models\CandidatePhoto;
use App\Models\Organization;
use App\Models\PlaceCandidate;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Tests\Feature\Api\PublicApiTestCase;

class CommonsPhotosTest extends PublicApiTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $urls = config('mikke.osaka_city.datasets');
        Http::fake([
            $urls['landmarks'] => Http::response(file_get_contents(base_path('tests/Fixtures/osaka_landmarks.csv'))),
            $urls['culture'] => Http::response(file_get_contents(base_path('tests/Fixtures/osaka_culture.csv'))),
            'commons.wikimedia.org/*' => Http::response($this->commonsResponse()),
        ]);
        $this->artisan('mikke:import-osaka')->assertSuccessful();

        $file = tempnam(sys_get_temp_dir(), 'drafts');
        file_put_contents($file, json_encode(['source' => 'osaka-city', 'drafts' => [[
            'name' => '通天閣', 'story' => '本文',
            'photos' => ['File:Free photo.jpg', 'Missing photo.jpg', 'File:Not free.jpg', 'File:free_lower.jpg'],
        ]]]));
        $this->artisan('mikke:load-story-drafts', ['file' => [$file]])->assertSuccessful();
    }

    private function commonsResponse(): array
    {
        $info = fn (string $license, string $artist): array => [[
            'url' => 'https://upload.wikimedia.org/a.jpg',
            'thumburl' => 'https://upload.wikimedia.org/thumb/a.jpg',
            'descriptionurl' => 'https://commons.wikimedia.org/wiki/File:a.jpg',
            'width' => 4000, 'height' => 3000,
            'extmetadata' => [
                'LicenseShortName' => ['value' => $license],
                'LicenseUrl' => ['value' => 'https://creativecommons.org/licenses/by-sa/4.0'],
                'Artist' => ['value' => $artist],
            ],
        ]];

        return ['query' => [
            'normalized' => [['from' => 'File:free_lower.jpg', 'to' => 'File:Free lower.jpg']],
            'pages' => [
                ['title' => 'File:Free photo.jpg', 'imageinfo' => $info('CC BY-SA 4.0', '<a href="//commons.wikimedia.org/wiki/User:X">Taro &amp; Hanako</a>')],
                ['title' => 'File:Missing photo.jpg', 'missing' => true],
                ['title' => 'File:Not free.jpg', 'imageinfo' => $info('Fair use', 'Y')],
                ['title' => 'File:Free lower.jpg', 'imageinfo' => $info('Public domain', 'Z')],
            ],
        ]];
    }

    public function test_fetches_license_and_author_and_hides_unusable_photos(): void
    {
        $this->assertSame(4, CandidatePhoto::where('status', 'pending')->count());

        $this->artisan('mikke:fetch-commons-photos')
            ->expectsOutput('Photos: 2 ok, 1 not found, 1 not free.')
            ->assertSuccessful();

        $free = CandidatePhoto::where('file_title', 'File:Free photo.jpg')->sole();
        $this->assertSame(['ok', 'CC BY-SA 4.0', 'Taro & Hanako'], [$free->status, $free->license, $free->artist]);
        $this->assertSame('ok', CandidatePhoto::where('file_title', 'File:free_lower.jpg')->value('status'));
        $this->assertSame('missing', CandidatePhoto::where('file_title', 'File:Missing photo.jpg')->value('status'));
        $this->assertSame('not_free', CandidatePhoto::where('file_title', 'File:Not free.jpg')->value('status'));

        Http::assertSent(fn ($request) => str_contains($request->url(), 'commons.wikimedia.org')
            && str_starts_with($request->header('User-Agent')[0] ?? '', 'MIKKE/'));

        $admin = User::factory()->create();
        $admin->organizations()->attach(Organization::create(['name' => 'MIKKE'])->id, ['role' => Organization::ROLE_OWNER]);
        $item = collect($this->actingAs($admin)->getJson('/api/v1/admin/candidates')->json('data'))->firstWhere('name', '通天閣');

        $this->assertCount(2, $item['photos']);
        $this->assertSame('Taro & Hanako', $item['photos'][0]['artist']);
        $this->assertSame('Wikimedia Commons', $item['photos'][0]['source']);

        // 取得済みのものは再取得しない。
        $this->artisan('mikke:fetch-commons-photos')->expectsOutput('Photos: 0 ok, 0 not found, 0 not free.');
        $this->assertSame(1, PlaceCandidate::where('name', '通天閣')->sole()->photos()->where('sort_order', 0)->count());
    }
}
