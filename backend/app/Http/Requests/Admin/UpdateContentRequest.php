<?php

namespace App\Http\Requests\Admin;

use App\Models\Content;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** 管理画面での記事の保存。本文は段落の配列、出典は題とURLの配列で受け取る。 */
class UpdateContentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'summary' => ['nullable', 'string', 'max:1000'],
            'status' => ['required', Rule::in([Content::STATUS_DRAFT, Content::STATUS_PUBLISHED, Content::STATUS_ARCHIVED])],
            'paragraphs' => ['required', 'array', 'min:1', 'max:60'],
            'paragraphs.*' => ['required', 'string', 'max:5000'],
            'sources' => ['present', 'array', 'max:30'],
            'sources.*.title' => ['required', 'string', 'max:500'],
            'sources.*.url' => ['nullable', 'url:http,https', 'max:1000'],
        ];
    }
}
