<?php

namespace Tests\Feature\Admin;

use App\Models\Organization;
use App\Models\User;
use App\Support\GeoPoint;
use Illuminate\Support\Facades\Http;
use Tests\Feature\Api\PublicApiTestCase;

class GooglePlaceLinkTest extends PublicApiTestCase
{
    public function test_links_places_and_candidates_to_google_place_ids(): void
    {
        $place = $this->place(['name' => '難波八阪神社', 'location' => new GeoPoint(34.661222, 135.496694)]);
        $urls = config('mikke.osaka_city.datasets');
        Http::fake([
            $urls['landmarks'] => Http::response(file_get_contents(base_path('tests/Fixtures/osaka_landmarks.csv'))),
            $urls['culture'] => Http::response(file_get_contents(base_path('tests/Fixtures/osaka_culture.csv'))),
        ]);
        $this->artisan('mikke:import-osaka')->assertSuccessful();

        $this->assertError($this->getJson('/api/v1/admin/google-places'), 401, 'unauthenticated');

        $admin = User::factory()->create();
        $admin->organizations()->attach(Organization::create(['name' => 'MIKKE'])->id, ['role' => Organization::ROLE_OWNER]);
        $this->actingAs($admin);

        $items = collect($this->getJson('/api/v1/admin/google-places')->assertOk()->json('data'));
        $this->assertSame($place->public_id, $items->firstWhere('kind', 'place')['id']);
        $candidate = $items->where('kind', 'candidate')->firstWhere('name', '通天閣');
        $this->assertNotNull($candidate);
        $this->assertNull($items->firstWhere('name', '遠くの寺'));

        $this->postJson('/api/v1/admin/google-places', ['kind' => 'place', 'id' => $place->public_id, 'google_place_id' => 'ChIJabc_123-x'])
            ->assertOk()->assertJsonPath('data.google_place_id', 'ChIJabc_123-x');
        $this->getJson("/api/v1/places/{$place->public_id}")->assertJsonPath('data.google_place_id', 'ChIJabc_123-x');

        $this->postJson('/api/v1/admin/google-places', ['kind' => 'candidate', 'id' => $candidate['id'], 'google_place_id' => 'ChIJxyz'])->assertOk();
        $this->postJson('/api/v1/admin/google-places', ['kind' => 'candidate', 'id' => $candidate['id'], 'google_place_id' => null])
            ->assertOk()->assertJsonPath('data.google_place_id', null);

        $this->assertError($this->postJson('/api/v1/admin/google-places', ['kind' => 'place', 'id' => $place->public_id, 'google_place_id' => '<script>']), 422, 'validation_error');
        $this->assertError($this->postJson('/api/v1/admin/google-places', ['kind' => 'candidate', 'id' => 'abc', 'google_place_id' => 'x']), 404, 'not_found');
    }
}
