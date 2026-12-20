<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CollectionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->public_id,
            'title' => $this->title,
            'summary' => $this->summary,
            'cover' => $this->cover ? new MediaResource($this->cover) : null,
            'lead_content' => new ContentSummaryResource($this->contents->first()),
        ];
    }
}
