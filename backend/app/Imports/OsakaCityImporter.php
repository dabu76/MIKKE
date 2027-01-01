<?php

namespace App\Imports;

use App\Models\ImportRun;
use App\Models\PlaceCandidate;
use App\Support\GeoPoint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

/**
 * 大阪市の施設情報CSVを読み、前回との違いを place_candidates に記録する。
 * 公開中の場所（places）は変えない。公開するかは管理者が決める。
 *
 * - 新しく現れた施設: change_type=new、確認待ち
 * - 内容が変わった施設: change_type=changed、確認待ちに戻す（除外済みは除外のまま）
 * - 一覧から消えた施設: change_type=removed、確認待ちに戻す（除外済みは除外のまま）
 */
class OsakaCityImporter
{
    public const SOURCE = 'osaka-city';

    /** CSVの列の並び。「分類」が2回あるため、名前ではなく位置で読む。 */
    private const HEADER = ['施設名称', '所在地', '施設名かな', 'カテゴリ', '分類', 'TEL', 'FAX', 'URL', 'URL2', 'バリアフリー情報', '詳細情報', '備考', '経度', '緯度', '分類'];

    /** 大阪市の範囲から明らかに外れた座標は誤りとして読み飛ばす。 */
    private const BOUNDS = ['lat' => [34.4, 34.9], 'lng' => [135.2, 135.8]];

    public function __construct(private readonly PlaceMatcher $matcher) {}

    /**
     * @param  array<string, string>  $files  データセット名 => ローカルのCSVパス。指定のないものはダウンロードする。
     */
    public function run(array $files = []): ImportRun
    {
        $run = ImportRun::create(['source' => self::SOURCE, 'status' => 'running', 'started_at' => now()]);

        try {
            $rows = [];
            foreach (config('mikke.osaka_city.datasets') as $dataset => $url) {
                $csv = isset($files[$dataset]) ? $this->readFile($files[$dataset]) : $this->download($url);
                $rows[$dataset] = $this->parse($csv, $dataset);
            }

            $counts = DB::transaction(fn (): array => $this->apply($rows));
            $run->update(['status' => 'succeeded', 'finished_at' => now(), ...$counts]);
        } catch (Throwable $e) {
            $run->update(['status' => 'failed', 'finished_at' => now(), 'error' => mb_substr($e->getMessage(), 0, 2000)]);

            throw $e;
        }

        return $run;
    }

    /** @return list<array<string, mixed>> */
    public function parse(string $csv, string $dataset): array
    {
        $csv = preg_replace('/^\xEF\xBB\xBF/', '', $csv);
        $stream = fopen('php://memory', 'r+');
        fwrite($stream, $csv);
        rewind($stream);

        $header = fgetcsv($stream, escape: '');
        if ($header !== self::HEADER) {
            throw new RuntimeException("Unexpected CSV columns in {$dataset}. The file format may have changed.");
        }

        $rows = [];
        $seen = [];
        while (($cells = fgetcsv($stream, escape: '')) !== false) {
            if ($cells === [null] || count($cells) < 14) {
                continue;
            }
            $cells = array_map(fn (?string $v): ?string => ($v = trim((string) $v)) === '' ? null : $v, $cells);
            [$name, $address, $kana, , $category, $tel, , $url, $url2, , $description] = $cells;
            $lng = (float) $cells[12];
            $lat = (float) $cells[13];

            if ($name === null || $lat < self::BOUNDS['lat'][0] || $lat > self::BOUNDS['lat'][1]
                || $lng < self::BOUNDS['lng'][0] || $lng > self::BOUNDS['lng'][1]) {
                continue;
            }

            // 同じ名称・所在地の行があれば、2件目以降は番号を付けて区別する。
            $base = $dataset.'|'.$name.'|'.$address;
            $seen[$base] = ($seen[$base] ?? 0) + 1;
            $key = sha1($seen[$base] === 1 ? $base : $base.'|'.$seen[$base]);

            $fields = [
                'name' => mb_substr($name, 0, 255),
                'kana' => $kana === null ? null : mb_substr($kana, 0, 255),
                'address' => $address === null ? null : mb_substr($address, 0, 500),
                'category' => $category === null ? null : mb_substr($category, 0, 100),
                'tel' => $tel === null ? null : mb_substr($tel, 0, 255),
                'url' => $url,
                'url2' => $url2,
                'description' => $description,
                'latitude' => round($lat, 7),
                'longitude' => round($lng, 7),
            ];
            $rows[] = ['source_key' => $key, 'dataset' => $dataset, 'content_hash' => sha1(json_encode($fields)), ...$fields];
        }
        fclose($stream);

        return $rows;
    }

    /**
     * @param  array<string, list<array<string, mixed>>>  $rowsByDataset
     * @return array{fetched_count: int, new_count: int, changed_count: int, removed_count: int}
     */
    private function apply(array $rowsByDataset): array
    {
        $counts = ['fetched_count' => 0, 'new_count' => 0, 'changed_count' => 0, 'removed_count' => 0];
        $now = now();

        foreach ($rowsByDataset as $dataset => $rows) {
            $existing = PlaceCandidate::where('source', self::SOURCE)->where('dataset', $dataset)->get()->keyBy('source_key');
            $active = $existing->whereNull('removed_at')->count();

            if ($active > 0 && count($rows) < $active * config('mikke.osaka_city.min_ratio')) {
                throw new RuntimeException(sprintf('%s has only %d rows (previously %d). Nothing was changed.', $dataset, count($rows), $active));
            }

            $counts['fetched_count'] += count($rows);
            $seen = [];

            foreach ($rows as $row) {
                $seen[$row['source_key']] = true;
                $candidate = $existing->get($row['source_key']);
                $attributes = $this->attributes($row);

                if ($candidate === null) {
                    $candidate = PlaceCandidate::create([
                        ...$attributes, 'source' => self::SOURCE, 'change_type' => 'new',
                        'first_seen_at' => $now, 'last_seen_at' => $now, 'changed_at' => $now,
                    ]);
                    $this->matcher->match($candidate);
                    $counts['new_count']++;

                    continue;
                }

                $reappeared = $candidate->removed_at !== null;
                if ($candidate->content_hash === $row['content_hash'] && ! $reappeared) {
                    $candidate->updateQuietly(['last_seen_at' => $now]);

                    continue;
                }

                $candidate->update([
                    ...$attributes,
                    'change_type' => $reappeared ? 'new' : 'changed',
                    'review_status' => $candidate->review_status === 'rejected' ? 'rejected' : 'pending',
                    'last_seen_at' => $now, 'changed_at' => $now, 'removed_at' => null,
                ]);
                $this->matcher->match($candidate);
                $counts[$reappeared ? 'new_count' : 'changed_count']++;
            }

            foreach ($existing as $key => $candidate) {
                if (isset($seen[$key]) || $candidate->removed_at !== null) {
                    continue;
                }
                $candidate->update([
                    'change_type' => 'removed',
                    'review_status' => $candidate->review_status === 'rejected' ? 'rejected' : 'pending',
                    'removed_at' => $now, 'changed_at' => $now,
                ]);
                $counts['removed_count']++;
            }
        }

        return $counts;
    }

    /** @param array<string, mixed> $row */
    private function attributes(array $row): array
    {
        $attributes = collect($row)->except(['latitude', 'longitude'])->all();
        $attributes['location'] = new GeoPoint($row['latitude'], $row['longitude']);

        return $attributes;
    }

    private function download(string $url): string
    {
        return Http::timeout(60)->retry(3, 2000)->get($url)->throw()->body();
    }

    private function readFile(string $path): string
    {
        if (! is_file($path)) {
            throw new RuntimeException("File not found: {$path}");
        }

        return file_get_contents($path);
    }
}
