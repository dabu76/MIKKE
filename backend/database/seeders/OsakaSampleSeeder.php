<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Collection;
use App\Models\Content;
use App\Models\ContentSource;
use App\Models\Organization;
use App\Models\Place;
use App\Models\PlaceType;
use App\Models\Region;
use App\Support\GeoPoint;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * 開発用サンプル（大阪4エリア）。すでにある場所・コンテンツは上書きしない。
 * 編集レビュー前の内容を公開状態で入れるため、本番環境では実行できない。
 */
class OsakaSampleSeeder extends Seeder
{
    private Organization $organization;

    private CarbonImmutable $publishedAt;

    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('サンプルデータは本番環境に投入できません。');
        }

        $data = require __DIR__.'/data/osaka_sample.php';
        $this->publishedAt = CarbonImmutable::parse('2026-12-19 00:00:00', 'UTC');

        DB::transaction(function () use ($data): void {
            $this->organization = Organization::firstOrCreate(['name' => $data['organization']]);

            foreach ($data['places'] as $entry) {
                $this->seedStory($entry['story'], [$this->seedPlace($entry['place'])->id]);
            }

            foreach ($data['region_stories'] as $entry) {
                $region = Region::where('slug', $entry['region'])->firstOrFail();
                $placeIds = array_map(
                    fn (string $name): int => $this->ownPlaces()->where('name', $name)->firstOrFail()->id,
                    $entry['places'],
                );
                $this->seedStory($entry['story'], $placeIds, [$region->id]);
            }

            foreach (require __DIR__.'/data/osaka_collections.php' as $order => $row) {
                $this->seedCollection($order, $row);
            }
        });
    }

    private function ownPlaces()
    {
        return Place::where('created_by_organization_id', $this->organization->id);
    }

    private function seedPlace(array $row): Place
    {
        [$region, $name, $types, $latitude, $longitude, $address, $description] = $row;

        if ($existing = $this->ownPlaces()->where('name', $name)->first()) {
            return $existing;
        }

        $place = Place::create([
            'region_id' => Region::where('slug', $region)->firstOrFail()->id,
            'created_by_organization_id' => $this->organization->id,
            'name' => $name,
            'description' => $description,
            'address' => $address,
            'location' => new GeoPoint($latitude, $longitude),
            'status' => Place::STATUS_PUBLISHED,
        ]);
        $place->types()->attach($this->ids(PlaceType::class, $types));

        return $place;
    }

    /**
     * @param  list<int>  $placeIds
     * @param  list<int>  $regionIds
     */
    private function seedStory(array $row, array $placeIds, array $regionIds = []): void
    {
        [$title, $summary, $categories, $paragraphs, $sources] = $row;
        $this->publishedAt = $this->publishedAt->addMinute();

        $key = ['owner_organization_id' => $this->organization->id, 'title' => $title];

        if (Content::where($key)->exists()) {
            return;
        }

        $content = Content::create([
            ...$key,
            'summary' => $summary,
            'status' => Content::STATUS_PUBLISHED,
            'first_published_at' => $this->publishedAt,
            'last_published_at' => $this->publishedAt,
        ]);
        $content->places()->attach($placeIds);
        $content->regions()->attach($regionIds);
        $content->categories()->attach($this->ids(Category::class, $categories));

        foreach ($paragraphs as $order => $body) {
            $content->sections()->create(['block_type' => 'text', 'body' => $body, 'sort_order' => $order]);
        }

        foreach ($sources as [$type, $sourceTitle, $url]) {
            $content->sources()->attach(ContentSource::firstOrCreate([
                'organization_id' => $this->organization->id,
                'source_type' => $type,
                'url' => $url,
            ], ['title' => $sourceTitle])->id);
        }
    }

    private function seedCollection(int $order, array $row): void
    {
        [$title, $summary, $contentTitles] = $row;
        $key = ['organization_id' => $this->organization->id, 'title' => $title];

        if (Collection::where($key)->exists()) {
            return;
        }

        $collection = Collection::create([
            ...$key,
            'summary' => $summary,
            'is_featured' => $order === 0,
            'sort_order' => $order,
            'status' => Collection::STATUS_PUBLISHED,
        ]);

        foreach ($contentTitles as $position => $contentTitle) {
            $content = Content::where('owner_organization_id', $this->organization->id)
                ->where('title', $contentTitle)->firstOrFail();
            $collection->contents()->attach($content->id, ['sort_order' => $position]);
        }
    }

    /** @return list<int> */
    private function ids(string $model, array $slugs): array
    {
        $ids = $model::whereIn('slug', $slugs)->pluck('id')->all();

        if (count($ids) !== count($slugs)) {
            throw new RuntimeException($model.' に未登録の slug があります: '.implode(', ', $slugs));
        }

        return $ids;
    }
}
