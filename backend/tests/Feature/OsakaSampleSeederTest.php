<?php

namespace Tests\Feature;

use App\Models\Collection;
use App\Models\Content;
use App\Models\Place;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class OsakaSampleSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_sample_data_is_complete_and_can_be_seeded_twice(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(19, Place::published()->count());
        $this->assertSame(23, Content::publiclyVisible()->count());
        $this->assertSame(6, Collection::publiclyVisible()->count());
        $this->assertSame(1, Collection::where('is_featured', true)->count());
        $this->assertSame(0, Content::doesntHave('sources')->count());
        $this->assertSame(0, Content::doesntHave('sections')->count());
        $this->assertSame(0, Place::doesntHave('contents')->count());

        // 緯度・経度の取り違えがないこと（4エリアは難波駅から2km以内）。
        $this->assertSame(0, (int) DB::scalar(
            "SELECT count(*) FROM places WHERE NOT ST_DWithin(location, 'SRID=4326;POINT(135.5019 34.6663)'::geography, 2000)",
        ));
        $this->getJson('/api/v1/places?limit=50')->assertOk()->assertJsonCount(19, 'data');
    }
}
