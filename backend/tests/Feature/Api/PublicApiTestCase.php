<?php

namespace Tests\Feature\Api;

use App\Models\Category;
use App\Models\Content;
use App\Models\Organization;
use App\Models\Place;
use App\Models\Region;
use App\Support\GeoPoint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

abstract class PublicApiTestCase extends TestCase
{
    use RefreshDatabase;

    protected Organization $organization;

    protected Region $region;

    protected function setUp(): void
    {
        parent::setUp();

        $this->organization = Organization::create(['name' => 'テスト組織']);
        $this->region = Region::create(['name' => '難波', 'slug' => 'namba']);
    }

    protected function place(array $attributes = []): Place
    {
        return Place::create([
            'region_id' => $this->region->id,
            'created_by_organization_id' => $this->organization->id,
            'name' => 'テストの場所',
            'location' => new GeoPoint(34.667861, 135.502639),
            'status' => Place::STATUS_PUBLISHED,
            ...$attributes,
        ]);
    }

    protected function content(array $attributes = [], ?Place $place = null, ?Category $category = null): Content
    {
        $content = Content::create([
            'owner_organization_id' => $this->organization->id,
            'title' => 'テストのコンテンツ',
            'status' => Content::STATUS_PUBLISHED,
            'first_published_at' => now()->subDay(),
            'last_published_at' => now()->subDay(),
            ...$attributes,
        ]);
        $place && $content->places()->attach($place->id);
        $category && $content->categories()->attach($category->id);

        return $content;
    }

    protected function category(string $slug): Category
    {
        return Category::create(['slug' => $slug, 'name' => $slug]);
    }

    protected function assertError(TestResponse $response, int $status, string $code): void
    {
        $response->assertStatus($status)
            ->assertJsonPath('error.code', $code)
            ->assertJsonStructure(['error' => ['code', 'message', 'details']]);
        $this->assertSame(['error'], array_keys($response->json()));
    }

    /** next_cursorが尽きるまでたどり、idを順に集める。 */
    protected function collectIds(string $path, int $limit): array
    {
        $ids = [];
        $cursor = null;

        for ($page = 0; $page < 50; $page++) {
            $response = $this->getJson($path.'?'.http_build_query(array_filter(['limit' => $limit, 'cursor' => $cursor])))->assertOk();
            array_push($ids, ...$response->json('data.*.id'));

            if (($cursor = $response->json('meta.next_cursor')) === null) {
                return $ids;
            }
        }

        $this->fail('Pagination did not terminate.');
    }
}
