<?php

namespace Tests\Feature\Admin;

use App\Imports\PlaceMatcher;
use App\Models\ImportRun;
use App\Models\PlaceCandidate;
use App\Support\GeoPoint;
use Illuminate\Support\Facades\Http;
use Tests\Feature\Api\PublicApiTestCase;

class OsakaCityImportTest extends PublicApiTestCase
{
    private string $landmarks;

    private string $culture;

    protected function setUp(): void
    {
        parent::setUp();
        $this->landmarks = file_get_contents(base_path('tests/Fixtures/osaka_landmarks.csv'));
        $this->culture = file_get_contents(base_path('tests/Fixtures/osaka_culture.csv'));
        $this->place(['name' => '難波八阪神社', 'location' => new GeoPoint(34.661222, 135.496694)]);
        $this->fakeSources();
    }

    /** @var array<string, array{0: string, 1: int}> URL => [本文, ステータス] */
    private array $responses = [];

    /** Http::fake は先に登録したものが優先されるため、一度だけ登録して中身を差し替える。 */
    private function fakeSources(?string $landmarks = null, ?string $culture = null, int $landmarksStatus = 200): void
    {
        $urls = config('mikke.osaka_city.datasets');
        $first = $this->responses === [];
        $this->responses = [
            $urls['landmarks'] => ["\xEF\xBB\xBF".($landmarks ?? $this->landmarks), $landmarksStatus],
            $urls['culture'] => [$culture ?? $this->culture, 200],
        ];

        if ($first) {
            Http::fake(fn ($request) => Http::response(...($this->responses[$request->url()] ?? ['', 404])));
        }
    }

    private function import(): void
    {
        $this->artisan('mikke:import-osaka')->assertSuccessful();
    }

    private function candidate(string $name): PlaceCandidate
    {
        return PlaceCandidate::where('name', $name)->firstOrFail();
    }

    public function test_first_import_creates_candidates_and_links_nearby_places(): void
    {
        $this->import();

        // 座標が大阪市の範囲外の行は読み飛ばす。
        $this->assertSame(4, PlaceCandidate::count());
        $this->assertSame(4, PlaceCandidate::where('change_type', 'new')->where('review_status', 'pending')->count());

        $shrine = $this->candidate('難波八阪神社');
        $this->assertSame('神社', $shrine->category);
        $this->assertNotNull($shrine->place_id);
        $this->assertSame($this->region->id, $shrine->region_id);
        $this->assertLessThan(200, $shrine->distance_m);

        $tower = $this->candidate('通天閣');
        $this->assertNull($tower->place_id);
        $this->assertSame($this->region->id, $tower->region_id);

        $far = $this->candidate('遠くの寺');
        $this->assertNull($far->region_id);

        $run = ImportRun::sole();
        $this->assertSame(['succeeded', 4, 4, 0, 0], [$run->status, $run->fetched_count, $run->new_count, $run->changed_count, $run->removed_count]);
    }

    public function test_second_import_without_changes_changes_nothing(): void
    {
        $this->import();
        PlaceCandidate::query()->update(['review_status' => 'approved']);
        $this->import();

        $this->assertSame(4, PlaceCandidate::where('review_status', 'approved')->count());
        $this->assertSame([0, 0, 0], array_values(ImportRun::latest('id')->first()->only(['new_count', 'changed_count', 'removed_count'])));
    }

    public function test_changes_and_removals_come_back_for_review_but_rejections_stay(): void
    {
        $this->import();
        $this->candidate('難波八阪神社')->update(['review_status' => 'approved']);
        $this->candidate('通天閣')->update(['review_status' => 'rejected']);
        $this->candidate('中央図書館')->update(['review_status' => 'held']);

        $changed = str_replace(['古来難波下の宮と称した。', '明治45年に建設された。'], ['説明が更新された。', '説明が更新された。'], $this->landmarks);
        $this->fakeSources($changed, explode("\n", $this->culture)[0]."\n");
        // 文化・観光が0件になる。この確認では件数の下限を外し、「消えた」として扱わせる。
        config(['mikke.osaka_city.min_ratio' => 0]);
        $this->import();

        $shrine = $this->candidate('難波八阪神社');
        $this->assertSame(['changed', 'pending', '説明が更新された。'], [$shrine->change_type, $shrine->review_status, $shrine->description]);

        $tower = $this->candidate('通天閣');
        $this->assertSame(['changed', 'rejected'], [$tower->change_type, $tower->review_status]);

        $library = $this->candidate('中央図書館');
        $this->assertSame(['removed', 'pending'], [$library->change_type, $library->review_status]);
        $this->assertNotNull($library->removed_at);

        // 再び現れたら、新しい候補として確認待ちになる。
        $this->fakeSources($changed);
        $this->import();
        $library->refresh();
        $this->assertSame(['new', 'pending', null], [$library->change_type, $library->review_status, $library->removed_at]);
    }

    public function test_a_suspiciously_small_file_changes_nothing(): void
    {
        $this->import();
        $this->fakeSources(explode("\n", $this->landmarks)[0]."\n".explode("\n", $this->landmarks)[1]."\n");

        $this->artisan('mikke:import-osaka')->assertFailed();

        $this->assertSame(0, PlaceCandidate::whereNotNull('removed_at')->count());
        $this->assertSame('failed', ImportRun::latest('id')->first()->status);
    }

    public function test_a_changed_file_format_is_rejected(): void
    {
        $this->fakeSources("\"名前\",\"住所\"\n\"x\",\"y\"\n");

        $this->artisan('mikke:import-osaka')->assertFailed();

        $this->assertSame(0, PlaceCandidate::count());
        $this->assertStringContainsString('Unexpected CSV columns', ImportRun::sole()->error);
    }

    public function test_download_failure_is_recorded(): void
    {
        $this->fakeSources(landmarksStatus: 500);

        $this->artisan('mikke:import-osaka')->assertFailed();
        $this->assertSame('failed', ImportRun::sole()->status);
        $this->assertSame(0, PlaceCandidate::count());
    }

    public function test_local_files_can_be_imported(): void
    {
        $this->fakeSources('', '', 500);

        $this->artisan('mikke:import-osaka', ['--file' => [
            'landmarks='.base_path('tests/Fixtures/osaka_landmarks.csv'),
            'culture='.base_path('tests/Fixtures/osaka_culture.csv'),
        ]])->assertSuccessful();
        $this->assertSame(4, PlaceCandidate::count());

        $this->artisan('mikke:import-osaka', ['--file' => ['unknown=x.csv']])->assertFailed();
    }

    public function test_names_are_compared_loosely(): void
    {
        $matcher = app(PlaceMatcher::class);

        $this->assertTrue($matcher->similar('練（小森家住宅）', '練'));
        $this->assertTrue($matcher->similar('中央図書館', '大阪市立中央図書館'));
        $this->assertTrue($matcher->similar('ＡＢＣ寺', 'abc寺'));
        $this->assertFalse($matcher->similar('和光寺', '三津寺'));
        $this->assertFalse($matcher->similar('寺', '和光寺'));
    }
}
