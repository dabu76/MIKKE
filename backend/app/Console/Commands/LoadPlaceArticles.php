<?php

namespace App\Console\Commands;

use App\Models\Content;
use App\Models\ContentSource;
use App\Models\Place;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use JsonException;

/**
 * database/articles/*.json の場所・地域の記事を反映する。
 * 同じ題の記事があれば本文・概要・出典を差し替え、なければその場所の記事として新しく作る（公開状態）。
 * 何度実行しても同じ結果になる。
 * 例: php artisan mikke:load-place-articles
 */
class LoadPlaceArticles extends Command
{
    protected $signature = 'mikke:load-place-articles {file?* : JSON files (default: database/articles/*.json)}';

    protected $description = 'Load full articles for places (replaces the body of articles with the same title)';

    public function handle(): int
    {
        $files = $this->argument('file') ?: glob(database_path('articles/*.json'));
        $counts = ['updated' => 0, 'created' => 0];
        $missing = [];

        foreach ($files as $file) {
            try {
                $data = json_decode((string) @file_get_contents($file), true, flags: JSON_THROW_ON_ERROR);
            } catch (JsonException $e) {
                $this->error("Cannot read {$file}: {$e->getMessage()}");

                return self::FAILURE;
            }

            foreach ($data['articles'] ?? [] as $article) {
                // 場所ひとつの記事は place、地域の記事は places（複数）で書く。
                $names = $article['places'] ?? [$article['place']];
                $places = [];
                foreach ($names as $name) {
                    $place = Place::where('name', $name)->orderBy('id')->first();
                    $place === null ? $missing[] = $name : $places[] = $place;
                }
                if ($places === [] || count($places) !== count($names)) {
                    continue;
                }
                $counts[$this->apply($places, $article)]++;
            }
        }

        if ($missing !== []) {
            $this->warn('Place not found: '.implode('、', $missing));
        }
        $this->info("Articles: {$counts['updated']} updated, {$counts['created']} created.");

        return self::SUCCESS;
    }

    /** @param list<Place> $places */
    private function apply(array $places, array $article): string
    {
        return DB::transaction(function () use ($places, $article): string {
            $organizationId = $places[0]->created_by_organization_id;
            $content = Content::where('owner_organization_id', $organizationId)->where('title', $article['title'])->first();
            $status = $content === null ? 'created' : 'updated';

            if ($content === null) {
                $content = Content::create([
                    'owner_organization_id' => $organizationId,
                    'title' => $article['title'],
                    'summary' => $article['summary'],
                    'status' => Content::STATUS_PUBLISHED,
                    'first_published_at' => now(),
                    'last_published_at' => now(),
                ]);
                $content->places()->attach(array_map(fn (Place $place): int => $place->id, $places));
            } else {
                $content->update(['summary' => $article['summary']]);
            }

            $content->sections()->delete();
            foreach (array_values($article['paragraphs']) as $order => $body) {
                $content->sections()->create(['block_type' => 'text', 'body' => $body, 'sort_order' => $order]);
            }

            $sourceIds = [];
            foreach ($article['sources'] ?? [] as [$type, $title, $url]) {
                $sourceIds[] = ContentSource::firstOrCreate(
                    ['organization_id' => $organizationId, 'source_type' => $type, 'url' => $url],
                    ['title' => $title],
                )->id;
            }
            $content->sources()->sync($sourceIds);

            return $status;
        });
    }
}
