<?php

namespace App\Casts;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

/**
 * timestamptz をマイクロ秒・オフセット付きで扱う。
 *
 * カーソルページネーションは値を文字列化して次ページの条件に使う。標準のdatetimeキャストは
 * 秒未満とオフセットを落とし、ページ境界で重複・欠落が起きるため、並び替えに使う列はこれを使う。
 *
 * @implements CastsAttributes<CarbonImmutable, \DateTimeInterface|string>
 */
class AsPreciseDateTime implements CastsAttributes
{
    public const FORMAT = 'Y-m-d H:i:s.uP';

    public function get(Model $model, string $key, mixed $value, array $attributes): ?CarbonImmutable
    {
        return $value === null
            ? null
            : CarbonImmutable::parse($value, 'UTC')->utc()->settings(['toStringFormat' => self::FORMAT]);
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        return $value === null ? null : CarbonImmutable::parse($value, 'UTC')->utc()->format(self::FORMAT);
    }
}
