<?php

namespace App\Imports;

use App\Models\PlaceCandidate;
use Illuminate\Support\Facades\DB;

/**
 * 候補の近くにあるMIKKEの場所を探す。
 * - 1km以内でいちばん近い場所の地域を、候補の地域とする（どの街の候補かで絞り込むため）。
 * - 200m以内に名前の似た場所があれば、同じ場所とみなして結び付ける。
 */
class PlaceMatcher
{
    private const REGION_RADIUS_M = 1000;

    private const SAME_PLACE_RADIUS_M = 200;

    public function match(PlaceCandidate $candidate): void
    {
        $nearby = DB::select(<<<'SQL'
            SELECT p.id, p.region_id, p.name, ST_Distance(p.location, c.location) AS distance
            FROM place_candidates c
            JOIN places p ON ST_DWithin(p.location, c.location, ?)
            WHERE c.id = ? AND p.status <> 'archived'
            ORDER BY distance
            SQL, [self::REGION_RADIUS_M, $candidate->id]);

        $same = collect($nearby)->first(fn (object $place): bool => $place->distance <= self::SAME_PLACE_RADIUS_M
            && $this->similar($place->name, $candidate->name));

        $candidate->updateQuietly([
            'region_id' => $nearby[0]->region_id ?? null,
            'distance_m' => isset($nearby[0]) ? (int) round($nearby[0]->distance) : null,
            'place_id' => $same->id ?? null,
        ]);
    }

    public function similar(string $a, string $b): bool
    {
        [$a, $b] = [$this->normalize($a), $this->normalize($b)];

        if ($a === '' || $b === '') {
            return false;
        }

        // 1文字の名前（「練」など）は完全に一致したときだけ同じとみなす。
        return $a === $b || (min(mb_strlen($a), mb_strlen($b)) >= 2 && (str_contains($a, $b) || str_contains($b, $a)));
    }

    /** 全角・半角をそろえ、括弧の中身・括弧・空白を除く。「練（小森家住宅）」→「練」 */
    private function normalize(string $name): string
    {
        // intl 拡張がない環境（WindowsのPHPなど）でも動くよう、mbstring で全角英数・記号を半角にそろえる。
        $name = mb_convert_kana($name, 'asKV');
        $name = preg_replace('/\([^)]*\)|「|」|『|』|\s/u', '', $name);

        return mb_strtolower($name);
    }
}
