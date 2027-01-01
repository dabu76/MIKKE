<?php

namespace Tests\Feature\Api;

use App\Models\Place;
use App\Models\Region;
use Illuminate\Support\Str;

class PlaceApiTest extends PublicApiTestCase
{
    public function test_list_returns_only_published_places_without_internal_ids(): void
    {
        $visible = $this->place(['name' => '公開中']);
        // 時刻順に並ぶv7ではなく、登録順を推測できないv4を使う。
        $this->assertTrue(Str::isUuid($visible->public_id, 4));
        $this->place(['status' => Place::STATUS_DRAFT]);
        $this->place(['status' => Place::STATUS_ARCHIVED]);

        $response = $this->getJson('/api/v1/places')->assertOk()->assertJsonCount(1, 'data');

        $this->assertSame([
            'id' => $visible->public_id,
            'name' => '公開中',
            'description' => null,
            'address' => null,
            'location' => ['latitude' => 34.667861, 'longitude' => 135.502639],
            'region' => ['slug' => 'namba', 'name' => '難波'],
            'types' => [],
            'photos' => [],
            'google_place_id' => null,
        ], $response->json('data.0'));
        $this->assertSame(['limit' => 20, 'next_cursor' => null], $response->json('meta'));
        $this->assertSame(['data', 'meta'], array_keys($response->json()));
    }

    public function test_detail_is_not_found_for_hidden_unknown_and_internal_ids(): void
    {
        $visible = $this->place();
        $draft = $this->place(['status' => Place::STATUS_DRAFT]);

        $this->getJson("/api/v1/places/{$visible->public_id}")->assertOk()->assertJsonPath('data.id', $visible->public_id);

        foreach ([$draft->public_id, (string) Str::uuid(), (string) $visible->id] as $id) {
            $this->assertError($this->getJson("/api/v1/places/{$id}"), 404, 'not_found');
        }
    }

    public function test_place_contents_follow_visibility_of_both_sides(): void
    {
        $place = $this->place();
        $visible = $this->content([], $place);
        $this->content(['status' => 'draft'], $place);
        $this->content([], $this->place());
        $draftPlace = $this->place(['status' => Place::STATUS_DRAFT]);
        $this->content([], $draftPlace);

        $this->getJson("/api/v1/places/{$place->public_id}/contents")
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $visible->public_id);
        $this->assertError($this->getJson("/api/v1/places/{$draftPlace->public_id}/contents"), 404, 'not_found');
    }

    public function test_search_treats_wildcards_literally(): void
    {
        $this->place(['name' => '100%食堂']);
        $this->place(['name' => '法善寺', 'description' => '水掛不動']);

        $this->getJson('/api/v1/places?q='.urlencode('%'))->assertJsonCount(1, 'data')->assertJsonPath('data.0.name', '100%食堂');
        $this->getJson('/api/v1/places?q='.urlencode('水掛'))->assertJsonCount(1, 'data')->assertJsonPath('data.0.name', '法善寺');
        $this->getJson('/api/v1/places?q=_')->assertJsonCount(0, 'data');
    }

    public function test_category_filter_ignores_hidden_contents(): void
    {
        $food = $this->category('food');
        $match = $this->place();
        $this->content([], $match, $food);
        $this->content(['status' => 'draft'], $this->place(), $food);

        $this->getJson('/api/v1/places?category=food')->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $match->public_id);
    }

    public function test_region_filter_includes_descendants(): void
    {
        $city = Region::create(['name' => '大阪市', 'slug' => 'osaka-city']);
        $area = Region::create(['name' => '堀江', 'slug' => 'horie', 'parent_id' => $city->id]);
        $this->place();
        $child = $this->place(['region_id' => $area->id]);

        $this->getJson('/api/v1/places?region=osaka-city')->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $child->public_id);
    }

    public function test_cursor_visits_every_place_once_even_with_equal_timestamps(): void
    {
        $ids = [];
        foreach (['2026-12-01 00:00:00.123456+00', '2026-12-01 00:00:00.123457+00'] as $time) {
            for ($i = 0; $i < 4; $i++) {
                $place = $this->place();
                $place->forceFill(['created_at' => $time])->save();
                $ids[] = $place->public_id;
            }
        }

        $collected = $this->collectIds('/api/v1/places', 3);

        $this->assertCount(8, $collected);
        $this->assertEqualsCanonicalizing($ids, $collected);
    }

    public function test_cursor_does_not_expose_internal_id(): void
    {
        $this->place();
        $this->place();

        $cursor = $this->getJson('/api/v1/places?limit=1')->json('meta.next_cursor');

        $this->assertEqualsCanonicalizing(
            ['created_at', 'public_id', '_pointsToNextItems'],
            array_keys(json_decode(base64_decode(strtr($cursor, '-_', '+/')), true)),
        );
    }
}
