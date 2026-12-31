<?php

namespace App\Http\Resources;

use App\Models\Place;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** 一覧カード用（写真・タイトル・短い紹介文・カテゴリ）。 */
class ContentSummaryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        // カバーがない話は、取り上げている場所の保存済み写真を代わりに使う（撮影者・ライセンスつき）。
        $cover = $this->cover->first()
            ?? $this->places->first(fn (Place $place): bool => $place->relationLoaded('media') && $place->media->isNotEmpty())?->media->first();

        return [
            'id' => $this->public_id,
            'title' => $this->title,
            'summary' => $this->summary,
            'cover' => $cover ? new MediaResource($cover) : null,
            'categories' => LabelResource::collection($this->categories),
            'regions' => LabelResource::collection($this->regions),
            'places' => $this->places->map(fn (Place $place): array => [
                'id' => $place->public_id,
                'name' => $place->name,
                'region' => new LabelResource($place->region),
                'types' => LabelResource::collection($place->types),
            ]),
            'published_at' => $this->last_published_at->toIso8601ZuluString(),
        ];
    }
}
