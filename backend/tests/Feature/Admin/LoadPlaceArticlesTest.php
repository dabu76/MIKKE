<?php

namespace Tests\Feature\Admin;

use App\Models\Content;
use Tests\Feature\Api\PublicApiTestCase;

class LoadPlaceArticlesTest extends PublicApiTestCase
{
    private function file(array $articles): string
    {
        $file = tempnam(sys_get_temp_dir(), 'articles');
        file_put_contents($file, json_encode(['articles' => $articles]));

        return $file;
    }

    public function test_replaces_existing_articles_and_creates_missing_ones(): void
    {
        $place = $this->place(['name' => '法善寺']);
        $other = $this->place(['name' => '黒門市場']);
        $existing = $this->content(['title' => '苔をまとったお不動さん', 'summary' => '古い概要'], $place);
        $existing->sections()->create(['block_type' => 'text', 'body' => '古い本文', 'sort_order' => 0]);

        $file = $this->file([
            ['place' => '法善寺', 'title' => '苔をまとったお不動さん', 'summary' => '新しい概要',
                'paragraphs' => ['一段落目', '二段落目', '三段落目'],
                'sources' => [['url', 'ウィキペディア「法善寺」', 'https://ja.wikipedia.org/wiki/法善寺']]],
            ['place' => '黒門市場', 'title' => '消えた寺の門', 'summary' => '概要',
                'paragraphs' => ['本文'], 'sources' => []],
            ['place' => 'ない場所', 'title' => 'x', 'summary' => 'x', 'paragraphs' => ['x'], 'sources' => []],
            ['places' => ['法善寺', '黒門市場'], 'title' => '地域の記事', 'summary' => '概要',
                'paragraphs' => ['本文'], 'sources' => []],
        ]);

        $this->artisan('mikke:load-place-articles', ['file' => [$file]])
            ->expectsOutput('Place not found: ない場所')
            ->expectsOutput('Articles: 1 updated, 2 created.')
            ->assertSuccessful();

        $detail = $this->getJson("/api/v1/contents/{$existing->public_id}")->assertOk()->json('data');
        $this->assertSame('新しい概要', $detail['summary']);
        $this->assertSame(['一段落目', '二段落目', '三段落目'], array_column($detail['sections'], 'body'));
        $this->assertSame(['ウィキペディア「法善寺」'], array_column($detail['sources'], 'title'));

        $created = Content::where('title', '消えた寺の門')->sole();
        $this->assertSame([$other->id], $created->places()->pluck('places.id')->all());
        $this->getJson("/api/v1/contents/{$created->public_id}")->assertOk();

        $region = Content::where('title', '地域の記事')->sole();
        $this->assertEqualsCanonicalizing([$place->id, $other->id], $region->places()->pluck('places.id')->all());

        // 2回目は同じ結果（重複しない）。
        $this->artisan('mikke:load-place-articles', ['file' => [$file]])->expectsOutput('Articles: 3 updated, 0 created.');
        $this->assertSame(3, $existing->sections()->count());
    }

    public function test_the_bundled_articles_file_is_valid(): void
    {
        $data = json_decode(file_get_contents(database_path('articles/osaka-place-articles.json')), true, flags: JSON_THROW_ON_ERROR);
        $this->assertCount(23, $data['articles']);
        foreach ($data['articles'] as $article) {
            $label = $article['title'];
            $this->assertTrue(isset($article['place']) || isset($article['places']), $label);
            $this->assertGreaterThanOrEqual(6, count($article['paragraphs']), $label);
            $this->assertNotEmpty($article['sources'], $label);
        }
    }
}
