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
        $cover = $this->cover->first();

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
