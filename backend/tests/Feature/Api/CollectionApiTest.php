<?php

namespace Tests\Feature\Api;

use App\Models\Collection;
use App\Models\Content;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Str;

class CollectionApiTest extends PublicApiTestCase
{
    /** @param list<Content> $contents */
    private function collection(array $contents, array $attributes = []): Collection
    {
        $collection = Collection::create([
            'organization_id' => $this->organization->id, 'title' => 'テーマ', 'status' => 'published', ...$attributes,
        ]);
        foreach ($contents as $order => $content) {
            $collection->contents()->attach($content->id, ['sort_order' => $order]);
        }

        return $collection;
    }

    public function test_featured_is_separate_from_the_list(): void
    {
        $this->getJson('/api/v1/collections/featured')->assertOk()->assertExactJson(['data' => null]);

        $featured = $this->collection([$this->content()], ['is_featured' => true]);
        $normal = $this->collection([$this->content()]);

        $this->getJson('/api/v1/collections/featured')->assertJsonPath('data.id', $featured->public_id);
        $this->getJson('/api/v1/collections')->assertJsonPath('data.*.id', [$normal->public_id]);
    }

    public function test_only_one_published_featured_collection_is_allowed(): void
    {
        $this->collection([], ['is_featured' => true, 'status' => 'draft']);
        $this->collection([], ['is_featured' => true]);

        $this->expectException(UniqueConstraintViolationException::class);
        $this->collection([], ['is_featured' => true]);
    }

    public function test_hidden_and_empty_collections_are_not_listed(): void
    {
        $empty = $this->collection([]);
        $onlyDrafts = $this->collection([$this->content(['status' => 'draft'])]);
        $draft = $this->collection([$this->content()], ['status' => 'draft']);

        $this->getJson('/api/v1/collections')->assertJsonCount(0, 'data');
        foreach ([$empty->public_id, $onlyDrafts->public_id, $draft->public_id, (string) Str::uuid()] as $id) {
            $this->assertError($this->getJson("/api/v1/collections/{$id}/contents"), 404, 'not_found');
        }
    }

    public function test_list_and_contents_keep_editorial_order_across_pages(): void
    {
        $contents = array_map(fn () => $this->content(), range(1, 5));
        $hidden = $this->content(['status' => 'draft']);
        $first = $this->collection([$hidden, ...$contents], ['sort_order' => 1]);
        $others = array_map(fn (int $i) => $this->collection([$contents[0]], ['sort_order' => $i])->public_id, [2, 3, 4]);

        $this->assertSame([$first->public_id, ...$others], $this->collectIds('/api/v1/collections', 1));
        $this->assertSame(
            array_map(fn (Content $c) => $c->public_id, $contents),
            $this->collectIds("/api/v1/collections/{$first->public_id}/contents", 2),
        );
        $this->getJson('/api/v1/collections')->assertJsonPath('data.0.lead_content.id', $contents[0]->public_id);
    }

    public function test_cursor_from_another_list_is_rejected(): void
    {
        $this->content();
        $this->content();
        $cursor = $this->getJson('/api/v1/contents?limit=1')->json('meta.next_cursor');

        $this->assertError($this->getJson("/api/v1/collections?cursor={$cursor}"), 422, 'validation_error');
    }
}
