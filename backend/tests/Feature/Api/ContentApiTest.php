<?php

namespace Tests\Feature\Api;

use App\Models\ContentSource;
use App\Models\Media;
use App\Models\Place;
use Illuminate\Support\Carbon;

class ContentApiTest extends PublicApiTestCase
{
    public function test_only_published_contents_within_the_available_period_are_visible(): void
    {
        Carbon::setTestNow('2026-12-19 12:00:00');
        $visible = [
            $this->content(),
            $this->content(['available_from' => '2026-12-19 12:00:00']),
            $this->content(['available_until' => '2026-12-19 12:00:01']),
        ];
        $hidden = [
            $this->content(['status' => 'draft']),
            $this->content(['status' => 'archived']),
            $this->content(['last_published_at' => null]),
            $this->content(['available_from' => '2026-12-19 12:00:01']),
            $this->content(['available_until' => '2026-12-19 12:00:00']),
        ];

        $ids = $this->getJson('/api/v1/contents')->assertOk()->json('data.*.id');

        $this->assertEqualsCanonicalizing(array_map(fn ($c) => $c->public_id, $visible), $ids);
        foreach ($hidden as $content) {
            $this->assertError($this->getJson("/api/v1/contents/{$content->public_id}"), 404, 'not_found');
        }
    }

    public function test_detail_returns_sections_sources_and_only_published_places(): void
    {
        $place = $this->place();
        $content = $this->content(['title' => '物語'], $place, $this->category('history'));
        $content->places()->attach($this->place(['status' => Place::STATUS_DRAFT])->id);
        $media = Media::create([
            'organization_id' => $this->organization->id, 'storage_disk' => 'public', 'storage_path' => 'a.jpg',
            'mime_type' => 'image/jpeg', 'size_bytes' => 1, 'alt_text' => '写真', 'attribution_text' => '撮影者',
        ]);
        $content->media()->attach($media->id, ['role' => 'cover']);
        $content->sections()->create(['block_type' => 'image', 'media_id' => $media->id, 'sort_order' => 2]);
        $content->sections()->create(['block_type' => 'text', 'body' => '本文', 'sort_order' => 1]);
        $content->sources()->attach(ContentSource::create([
            'organization_id' => $this->organization->id, 'source_type' => 'book', 'title' => '町の本', 'citation' => '12頁',
        ])->id);

        $response = $this->getJson("/api/v1/contents/{$content->public_id}")->assertOk()
            ->assertJsonPath('data.title', '物語')
            ->assertJsonPath('data.cover.attribution', '撮影者')
            ->assertJsonPath('data.categories.0.slug', 'history')
            ->assertJsonPath('data.places.*.id', [$place->public_id])
            ->assertJsonPath('data.sections.0', ['type' => 'text', 'body' => '本文', 'image' => null])
            ->assertJsonPath('data.sections.1.image.alt', '写真')
            ->assertJsonPath('data.sources.0', ['type' => 'book', 'title' => '町の本', 'url' => null, 'citation' => '12頁']);

        $this->assertStringEndsWith('/storage/a.jpg', $response->json('data.cover.url'));
    }

    public function test_list_is_ordered_by_latest_publication_and_paginates_without_gaps(): void
    {
        $expected = [];
        for ($i = 0; $i < 7; $i++) {
            $expected[] = $this->content(['last_published_at' => "2026-12-01 00:00:00.00000{$i}+00"])->public_id;
        }

        $this->assertSame(array_reverse($expected), $this->collectIds('/api/v1/contents', 2));
    }

    public function test_region_filter_matches_direct_region_and_region_of_published_places(): void
    {
        $viaPlace = $this->content([], $this->place());
        $direct = $this->content();
        $direct->regions()->attach($this->region->id);
        $this->content([], $this->place(['status' => Place::STATUS_DRAFT]));

        $this->assertEqualsCanonicalizing(
            [$viaPlace->public_id, $direct->public_id],
            $this->getJson('/api/v1/contents?region=namba')->assertOk()->json('data.*.id'),
        );
    }

    public function test_timestamps_are_returned_in_utc(): void
    {
        $content = $this->content(['last_published_at' => '2026-12-19 09:00:00+09:00']);

        $this->getJson("/api/v1/contents/{$content->public_id}")->assertJsonPath('data.published_at', '2026-12-19T00:00:00Z');
        $this->assertSame('UTC', \DB::scalar('SHOW timezone'));
    }
}
