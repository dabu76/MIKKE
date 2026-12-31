<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class MediaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'url' => Storage::disk($this->storage_disk)->url($this->storage_path),
            'alt' => $this->alt_text,
            'width' => $this->width,
            'height' => $this->height,
            'attribution' => $this->attribution_text,
            'license_name' => $this->license_name,
            'license_url' => $this->license_url,
            'source_url' => $this->source_url,
        ];
    }
}
