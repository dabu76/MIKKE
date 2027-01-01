<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePlacePhotoRequest extends FormRequest
{
    /** 選べるライセンス。自分で撮った写真・許可を得た写真・自由ライセンスのみ。 */
    public const LICENSES = ['own', 'permission', 'CC BY 4.0', 'CC BY-SA 4.0', 'CC0', 'Public domain'];

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'file' => ['required', 'file', 'image', 'mimes:jpeg,png,webp', 'max:10240', 'dimensions:min_width=200,min_height=200'],
            // 撮影者・提供者。写真の下に必ず出す。
            'attribution' => ['required', 'string', 'max:200'],
            'license' => ['required', Rule::in(self::LICENSES)],
            'source_url' => ['nullable', 'url:http,https', 'max:1000'],
            'alt' => ['nullable', 'string', 'max:500'],
        ];
    }
}
