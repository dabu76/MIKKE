<?php

namespace Tests\Feature\Admin;

use App\Models\Content;
use App\Models\Organization;
use App\Models\User;
use Tests\Feature\Api\PublicApiTestCase;

class AdminContentTest extends PublicApiTestCase
{
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create();
        $this->admin->organizations()->attach($this->organization->id, ['role' => Organization::ROLE_OWNER]);
    }

    private function payload(array $overrides = []): array
    {
        return [
            'title' => '新しい題',
            'summary' => '新しい概要',
            'status' => Content::STATUS_PUBLISHED,
            'paragraphs' => ['一段落目', '二段落目'],
            'sources' => [
                ['title' => 'ウィキペディア「法善寺」', 'url' => 'https://ja.wikipedia.org/wiki/法善寺'],
                ['title' => '現地の案内板', 'url' => null],
            ],
            ...$overrides,
        ];
    }

    public function test_requires_login(): void
    {
        $content = $this->content();
        $this->getJson('/api/v1/admin/contents')->assertUnauthorized();
        $this->putJson("/api/v1/admin/contents/{$content->public_id}", $this->payload())->assertUnauthorized();
    }

    public function test_lists_and_edits_an_article_and_the_public_page_changes(): void
    {
        $place = $this->place(['name' => '法善寺']);
        $content = $this->content(['title' => '古い題'], $place);
        $content->sections()->create(['block_type' => 'text', 'body' => '古い本文', 'sort_order' => 0]);
        $this->actingAs($this->admin);

        $this->getJson('/api/v1/admin/contents')->assertOk()
            ->assertJsonPath('data.0.title', '古い題')
            ->assertJsonPath('data.0.places', ['法善寺'])
            ->assertJsonPath('data.0.paragraph_count', 1);
        $this->getJson("/api/v1/admin/contents/{$content->public_id}")->assertOk()
            ->assertJsonPath('data.paragraphs', ['古い本文']);

        $this->putJson("/api/v1/admin/contents/{$content->public_id}", $this->payload())->assertOk()
            ->assertJsonPath('data.title', '新しい題')
            ->assertJsonPath('data.paragraphs', ['一段落目', '二段落目'])
            ->assertJsonPath('data.sources.1', ['title' => '現地の案内板', 'url' => null]);

        $public = $this->getJson("/api/v1/contents/{$content->public_id}")->assertOk()->json('data');
        $this->assertSame('新しい題', $public['title']);
        $this->assertSame(['一段落目', '二段落目'], array_column($public['sections'], 'body'));
    }

    public function test_unpublishing_hides_the_article_and_publishing_sets_dates(): void
    {
        $content = $this->content(['status' => Content::STATUS_DRAFT, 'first_published_at' => null, 'last_published_at' => null]);
        $this->actingAs($this->admin);

        $this->putJson("/api/v1/admin/contents/{$content->public_id}", $this->payload())->assertOk();
        $content->refresh();
        $this->assertNotNull($content->first_published_at);
        $first = $content->first_published_at;
        $this->getJson("/api/v1/contents/{$content->public_id}")->assertOk();

        $this->putJson("/api/v1/admin/contents/{$content->public_id}", $this->payload(['status' => Content::STATUS_DRAFT]))->assertOk();
        $this->getJson("/api/v1/contents/{$content->public_id}")->assertNotFound();

        $this->putJson("/api/v1/admin/contents/{$content->public_id}", $this->payload())->assertOk();
        $this->assertEquals($first, $content->refresh()->first_published_at);
    }

    public function test_validates_input_and_hides_other_organizations_articles(): void
    {
        $content = $this->content();
        $this->actingAs($this->admin);

        $this->putJson("/api/v1/admin/contents/{$content->public_id}", $this->payload(['paragraphs' => [], 'status' => 'x']))
            ->assertUnprocessable();
        $this->putJson("/api/v1/admin/contents/{$content->public_id}", $this->payload(['sources' => [['title' => 'a', 'url' => 'javascript:alert(1)']]]))
            ->assertUnprocessable();

        $other = Organization::create(['name' => '別の組織']);
        $foreign = $this->content(['owner_organization_id' => $other->id]);
        $this->getJson("/api/v1/admin/contents/{$foreign->public_id}")->assertNotFound();
        $this->putJson("/api/v1/admin/contents/{$foreign->public_id}", $this->payload())->assertNotFound();
        $this->assertCount(1, $this->getJson('/api/v1/admin/contents')->json('data'));
    }

    public function test_creates_a_draft_article_for_a_place(): void
    {
        $place = $this->place(['name' => '法善寺']);
        $this->actingAs($this->admin);

        $created = $this->postJson('/api/v1/admin/contents', ['title' => '新しい記事', 'place_id' => $place->public_id])
            ->assertCreated()
            ->assertJsonPath('data.status', 'draft')
            ->assertJsonPath('data.paragraphs', [])
            ->assertJsonPath('data.places.0.name', '法善寺')
            ->json('data.id');

        // 下書きは旅行者には見えない。本文を書いて公開すると見える。
        $this->getJson("/api/v1/contents/{$created}")->assertNotFound();
        $this->putJson("/api/v1/admin/contents/{$created}", $this->payload(['title' => '新しい記事']))->assertOk();
        $this->getJson("/api/v1/contents/{$created}")->assertOk()->assertJsonPath('data.title', '新しい記事');

        $this->postJson('/api/v1/admin/contents', ['title' => ''])->assertUnprocessable();
        $other = Organization::create(['name' => '別の組織']);
        $foreignPlace = $this->place(['created_by_organization_id' => $other->id]);
        $this->postJson('/api/v1/admin/contents', ['title' => 'x', 'place_id' => $foreignPlace->public_id])->assertNotFound();
    }
}
