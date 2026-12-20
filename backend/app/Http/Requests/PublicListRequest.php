<?php

namespace App\Http\Requests;

use App\Support\PublicCursor;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

/** 公開一覧APIの共通入力（limit / cursor / q / category / region）。 */
abstract class PublicListRequest extends FormRequest
{
    public const DEFAULT_LIMIT = 20;

    public const MAX_LIMIT = 50;

    /** @return array<string, 'datetime'|'integer'|'uuid'> 並び順の列と型 */
    abstract protected function cursorColumns(): array;

    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'limit' => ['sometimes', 'integer', 'between:1,'.self::MAX_LIMIT],
            'cursor' => ['sometimes', 'bail', 'string', 'max:500', function (string $attribute, mixed $value, Closure $fail): void {
                if (! PublicCursor::isValid($value, $this->cursorColumns())) {
                    $fail('カーソルが正しくありません。');
                }
            }],
            'q' => ['sometimes', 'nullable', 'string', 'max:100'],
            'category' => ['sometimes', 'string', 'max:100', 'exists:categories,slug'],
            'region' => ['sometimes', 'string', 'max:255', 'exists:regions,slug'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'integer' => ':attribute は整数で指定してください。',
            'between' => ':attribute は :min から :max の範囲で指定してください。',
            'string' => ':attribute は文字列で指定してください。',
            'max' => ':attribute は :max 文字以内で指定してください。',
            'exists' => '指定された :attribute は存在しません。',
        ];
    }

    public function limit(): int
    {
        return (int) $this->validated('limit', self::DEFAULT_LIMIT);
    }

    /** LIKEのワイルドカードを打ち消した部分一致パターン。未指定ならnull。 */
    public function searchPattern(): ?string
    {
        $q = trim((string) $this->validated('q'));

        return $q === '' ? null : '%'.addcslashes($q, '\\%_').'%';
    }
}
