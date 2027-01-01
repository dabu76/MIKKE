<?php

namespace Tests\Feature\Admin;

use App\Models\Content;
use App\Models\Organization;
use App\Models\Place;
use App\Models\PlaceCandidate;
use App\Models\User;
use App\Support\GeoPoint;
use Illuminate\Support\Facades\Http;
use Tests\Feature\Api\PublicApiTestCase;

class PlaceCandidateApiTest extends PublicApiTestCase
{
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->place(['name' => '難波八阪神社', 'location' => new GeoPoint(34.661222, 135.496694)]);
        $urls = config('mikke.osaka_city.datasets');
        Http::fake([
            $urls['landmarks'] => Http::response(file_get_contents(base_path('tests/Fixtures/osaka_landmarks.csv'))),
            $urls['culture'] => Http::response(file_get_contents(base_path('tests/Fixtures/osaka_culture.csv'))),
        ]);
        $this->artisan('mikke:import-osaka')->assertSuccessful();

        $this->admin = User::factory()->create();
        $this->admin->organizations()->attach(Organization::create(['name' => 'MIKKE'])->id, ['role' => Organization::ROLE_OWNER]);
    }

    public function test_requires_an_admin(): void
    {
        $this->assertError($this->getJson('/api/v1/admin/candidates'), 401, 'unauthenticated');
        $this->assertError($this->getJson('/api/v1/admin/candidates/summary'), 401, 'unauthenticated');
        $id = PlaceCandidate::value('id');
        $this->assertError($this->postJson("/api/v1/admin/candidates/{$id}/review", ['decision' => 'approved']), 401, 'unauthenticated');
        $this->assertSame(4, PlaceCandidate::where('review_status', 'pending')->count());
    }

    public function test_lists_pending_candidates_with_filters(): void
    {
        $this->actingAs($this->admin);

        $all = $this->getJson('/api/v1/admin/candidates')->assertOk();
        $this->assertCount(4, $all->json('data'));
        $this->assertSame(['data', 'meta'], array_keys($all->json()));

        $near = $this->getJson('/api/v1/admin/candidates?near=1')->assertOk()->json('data');
        $this->assertEqualsCanonicalizing(['難波八阪神社', '通天閣'], array_column($near, 'name'));

        $shrine = collect($near)->firstWhere('name', '難波八阪神社');
        $this->assertSame('難波八阪神社', $shrine['place']['name']);
        $this->assertSame('namba', $shrine['region']['slug']);
        $this->assertSame('new', $shrine['change_type']);

        $this->assertSame(['通天閣'], array_column($this->getJson('/api/v1/admin/candidates?q=つうてん')->json('data'), 'name'));
        $this->assertCount(0, $this->getJson('/api/v1/admin/candidates?q=100%25')->json('data'));
        $this->assertError($this->getJson('/api/v1/admin/candidates?review=nope'), 422, 'validation_error');
        $this->assertError($this->getJson('/api/v1/admin/candidates?cursor=broken'), 422, 'validation_error');
    }

    public function test_pages_with_a_cursor(): void
    {
        $this->actingAs($this->admin);
        $first = $this->getJson('/api/v1/admin/candidates?limit=3')->assertOk();
        $second = $this->getJson('/api/v1/admin/candidates?limit=3&cursor='.$first->json('meta.next_cursor'))->assertOk();

        $this->assertCount(1, $second->json('data'));
        $this->assertNull($second->json('meta.next_cursor'));
        $this->assertCount(4, array_unique([...$first->json('data.*.id'), ...$second->json('data.*.id')]));
    }

    public function test_reviews_a_candidate(): void
    {
        $this->actingAs($this->admin);
        $id = PlaceCandidate::where('name', '通天閣')->value('id');

        $this->postJson("/api/v1/admin/candidates/{$id}/review", ['decision' => 'held'])
            ->assertOk()->assertJsonPath('data.review_status', 'held');

        $candidate = PlaceCandidate::find($id);
        $this->assertSame($this->admin->id, $candidate->reviewed_by);
        $this->assertNotNull($candidate->reviewed_at);
        $this->assertNotContains($id, $this->getJson('/api/v1/admin/candidates')->json('data.*.id'));
        $this->assertContains($id, $this->getJson('/api/v1/admin/candidates?review=held')->json('data.*.id'));

        // 元に戻す。
        $this->postJson("/api/v1/admin/candidates/{$id}/review", ['decision' => 'pending'])
            ->assertOk()->assertJsonPath('data.review_status', 'pending')->assertJsonPath('data.reviewed_at', null);
        $this->assertNull($candidate->fresh()->reviewed_by);

        $this->assertError($this->postJson("/api/v1/admin/candidates/{$id}/review", ['decision' => 'publish']), 422, 'validation_error');
        $this->assertError($this->postJson('/api/v1/admin/candidates/999999/review', ['decision' => 'held']), 404, 'not_found');
    }

    public function test_summary(): void
    {
        $this->actingAs($this->admin);

        $this->getJson('/api/v1/admin/candidates/summary')->assertOk()
            ->assertJsonPath('data.pending', ['total' => 4, 'near' => 2, 'new' => 4, 'changed' => 0, 'removed' => 0])
            ->assertJsonPath('data.last_run.status', 'succeeded')
            ->assertJsonPath('data.last_run.fetched_count', 4);
    }

    public function test_story_drafts_are_loaded_and_shown(): void
    {
        $file = tempnam(sys_get_temp_dir(), 'drafts');
        file_put_contents($file, json_encode([
            'source' => 'osaka-city',
            'written_by' => 'test',
            'drafts' => [
                ['name' => '通天閣', 'story' => '下書き本文', 'notes' => 'メモ', 'sources' => [['title' => '出典', 'url' => 'https://example.com']]],
                ['name' => 'ない場所', 'story' => 'x'],
            ],
        ]));

        $this->artisan('mikke:load-story-drafts', ['file' => [$file]])
            ->expectsOutput('Loaded 1 story drafts.')
            ->expectsOutputToContain('ない場所')
            ->assertSuccessful();

        $this->actingAs($this->admin);
        $items = collect($this->getJson('/api/v1/admin/candidates')->json('data'));
        $this->assertSame('下書き本文', $items->firstWhere('name', '通天閣')['story']['draft']);
        $this->assertSame('出典', $items->firstWhere('name', '通天閣')['story']['sources'][0]['title']);
        $this->assertNull($items->firstWhere('name', '難波八阪神社')['story']);

        $this->artisan('mikke:load-story-drafts', ['file' => [$file.'.missing']])->assertFailed();
    }

    public function test_approving_publishes_the_candidate_as_a_place_with_its_story(): void
    {
        $this->actingAs($this->admin);
        $tower = PlaceCandidate::where('name', '通天閣')->sole();
        $tower->update([
            'story_draft' => "一段落目。二文目。\n\n二段落目。",
            'story_sources' => [['title' => '大阪市「通天閣」', 'url' => 'https://www.city.osaka.lg.jp/']],
        ]);

        $this->postJson("/api/v1/admin/candidates/{$tower->id}/review", ['decision' => 'approved'])->assertOk();
        $place = $tower->fresh()->place;
        $this->assertNotNull($place);
        $this->assertSame('通天閣', $place->name);

        $detail = $this->getJson("/api/v1/places/{$place->public_id}")->assertOk()->json('data');
        $this->assertSame('namba', $detail['region']['slug']);
        $stories = $this->getJson("/api/v1/places/{$place->public_id}/contents")->assertOk()->json('data');
        $this->assertSame(['通天閣'], array_column($stories, 'title'));
        $this->assertSame('一段落目。', $stories[0]['summary']);

        // もう一度採用しても、場所も記事も増えない。
        $this->postJson("/api/v1/admin/candidates/{$tower->id}/review", ['decision' => 'approved'])->assertOk();
        $this->assertSame(1, Place::where('name', '通天閣')->count());
        $this->assertSame(1, Content::where('title', '通天閣')->count());

        // 既存の場所と対応している候補は、新しい場所を作らない。
        $shrine = PlaceCandidate::where('name', '難波八阪神社')->sole();
        $this->postJson("/api/v1/admin/candidates/{$shrine->id}/review", ['decision' => 'approved'])->assertOk();
        $this->assertSame(1, Place::where('name', '難波八阪神社')->count());
    }

    public function test_the_publish_command_uses_the_curated_list_and_skips_candidates_outside_the_areas(): void
    {
        $far = PlaceCandidate::whereNull('region_id')->value('name');
        $file = tempnam(sys_get_temp_dir(), 'curation');
        file_put_contents($file, json_encode(['names' => ['通天閣', $far, 'ない候補']]));

        $this->artisan('mikke:publish-candidates', ['file' => [$file]])
            ->expectsOutput('Candidate not found: ない候補')
            ->expectsOutput('Published 1 places, skipped 1.')
            ->assertSuccessful();

        $this->assertSame('approved', PlaceCandidate::where('name', '通天閣')->value('review_status'));
        $this->assertTrue(Place::where('name', '通天閣')->exists());
        $this->assertFalse(Place::where('name', $far)->exists());
    }
}
