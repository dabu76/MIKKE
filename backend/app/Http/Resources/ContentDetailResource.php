<?php

namespace App\Http\Resources;

use App\Models\ContentSection;
use App\Models\ContentSource;
use Illuminate\Http\Request;

class ContentDetailResource extends ContentSummaryResource
{
    public function toArray(Request $request): array
    {
        return [
            ...parent::toArray($request),
            'first_published_at' => $this->first_published_at?->toIso8601ZuluString(),
            'available_until' => $this->available_until?->toIso8601ZuluString(),
            'sections' => $this->sections->map(fn (ContentSection $section): array => [
                'type' => $section->block_type,
                'body' => $section->body,
                'image' => $section->media ? new MediaResource($section->media) : null,
            ]),
            'gallery' => MediaResource::collection($this->gallery),
            'places' => PlaceResource::collection($this->places),
            'sources' => $this->sources->map(fn (ContentSource $source): array => [
                'type' => $source->source_type,
                'title' => $source->title,
                'url' => $source->url,
                'citation' => $source->citation,
            ]),
        ];
    }
}
