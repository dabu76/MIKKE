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
            // 保存してある写真（撮影者・ライセンスつき）。読み込んだときだけ出す。
            'photos' => MediaResource::collection($this->whenLoaded('media')),
            // 写真はこの ID でブラウザから Google に問い合わせる（保存はしない）。
            'google_place_id' => $this->google_place_id,
        ];
    }
}
