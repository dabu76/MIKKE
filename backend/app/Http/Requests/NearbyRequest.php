<?php

namespace App\Http\Requests;

use App\Support\GeoPoint;
use Illuminate\Foundation\Http\FormRequest;

class NearbyRequest extends FormRequest
{
    public const DEFAULT_RADIUS_M = 2000;

    public const MAX_RADIUS_M = 5000;

    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'radius_m' => ['sometimes', 'integer', 'between:100,'.self::MAX_RADIUS_M],
            'limit' => ['sometimes', 'integer', 'between:1,50'],
            'category' => ['sometimes', 'string', 'max:100', 'exists:categories,slug'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'required' => ':attribute は必須です。',
            'numeric' => ':attribute は数値で指定してください。',
            'integer' => ':attribute は整数で指定してください。',
            'between' => ':attribute は :min から :max の範囲で指定してください。',
            'exists' => '指定された :attribute は存在しません。',
        ];
    }

    public function origin(): GeoPoint
    {
        return new GeoPoint((float) $this->validated('latitude'), (float) $this->validated('longitude'));
    }

    public function radius(): int
    {
        return (int) $this->validated('radius_m', self::DEFAULT_RADIUS_M);
    }

    public function limit(): int
    {
        return (int) $this->validated('limit', 20);
    }
}
