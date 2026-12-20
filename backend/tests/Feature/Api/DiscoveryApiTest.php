<?php

namespace Tests\Feature\Api;

use App\Models\Region;
use App\Support\GeoPoint;

class DiscoveryApiTest extends PublicApiTestCase
{
    private const NAMBA = 'latitude=34.6663&longitude=135.5019';

    public function test_nearby_returns_places_with_contents_in_distance_order(): void
    {
        $far = $this->place(['location' => new GeoPoint(34.6753, 135.5019)]);   // 約1km北
        $near = $this->place(['location' => new GeoPoint(34.6672, 135.5019)]);  // 約100m北
        $outside = $this->place(['location' => new GeoPoint(34.7163, 135.5019)]);
        $draft = $this->place(['status' => 'draft']);
        foreach ([$far, $near, $outside, $draft] as $place) {
            $this->content([], $place);
        }
        $this->content(['status' => 'draft'], $this->place());

        $response = $this->getJson('/api/v1/discovery/nearby?'.self::NAMBA)->assertOk()
            ->assertJsonPath('data.*.place.id', [$near->public_id, $far->public_id])
            ->assertJsonPath('meta', ['radius_m' => 2000, 'limit' => 20]);

        $this->assertEqualsWithDelta(100, $response->json('data.0.distance_m'), 5);
        $this->assertEqualsWithDelta(1000, $response->json('data.1.distance_m'), 10);
        $this->getJson('/api/v1/discovery/nearby?radius_m=500&'.self::NAMBA)->assertJsonCount(1, 'data');
    }

    public function test_nearby_category_filters_places_and_their_contents(): void
    {
        $food = $this->category('food');
        $place = $this->place();
        $match = $this->content([], $place, $food);
        $this->content([], $place);
        $this->content([], $this->place());

        $this->getJson('/api/v1/discovery/nearby?category=food&'.self::NAMBA)
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.contents.*.id', [$match->public_id]);
    }

    public function test_nearby_validates_coordinates_and_limits(): void
    {
        foreach (['' => 'latitude', 'latitude=91&longitude=0' => 'latitude', 'latitude=0&longitude=181' => 'longitude',
            self::NAMBA.'&radius_m=5001' => 'radius_m', self::NAMBA.'&limit=51' => 'limit'] as $query => $field) {
            $response = $this->getJson("/api/v1/discovery/nearby?{$query}");
            $this->assertError($response, 422, 'validation_error');
            $this->assertArrayHasKey($field, $response->json('error.details'));
        }
    }

    public function test_regions_lists_only_regions_with_published_places(): void
    {
        Region::create(['name' => '空', 'slug' => 'empty']);
        $this->place();

        $this->getJson('/api/v1/regions')->assertExactJson(['data' => [['slug' => 'namba', 'name' => '難波']]]);
    }
}
