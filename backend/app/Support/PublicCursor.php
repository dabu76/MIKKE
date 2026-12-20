<?php

namespace App\Support;

use Illuminate\Pagination\Cursor;
use Illuminate\Support\Str;
use Throwable;

/** クライアントから届いたカーソルの検査。壊れた値を先頭ページ扱いやDBエラーにせず、入力エラーにする。 */
final class PublicCursor
{
    /** @param array<string, 'datetime'|'integer'|'uuid'> $columns 並び順の列と型 */
    public static function isValid(mixed $value, array $columns): bool
    {
        $cursor = is_string($value) ? Cursor::fromEncoded($value) : null;

        if ($cursor === null) {
            return false;
        }

        try {
            $values = array_combine(array_keys($columns), $cursor->parameters(array_keys($columns)));
        } catch (Throwable) {
            return false;
        }

        foreach ($columns as $name => $type) {
            $valid = match ($type) {
                'uuid' => Str::isUuid($values[$name]),
                'integer' => is_int($values[$name]) && abs($values[$name]) <= 2147483647,
                'datetime' => is_string($values[$name])
                    && preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}\.\d{6}\+00:00$/', $values[$name]) === 1
                    && strtotime($values[$name]) !== false,
            };

            if (! $valid) {
                return false;
            }
        }

        return true;
    }
}
