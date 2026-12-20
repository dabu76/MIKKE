<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PlaceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->public_id,
            'name' => $this->name,
            'description' => $this->description,
            'address' => $this->address,
            'location' => [
                'latitude' => $this->location->latitude,
                'longitude' => $this->location->longitude,
            ],
            'region' => new LabelResource($this->region),
            'types' => LabelResource::collection($this->types),
        ];
    }
}
