<?php

namespace App\Http\Resources\Admin;

use App\Models\PlaceCandidate;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

/** @mixin PlaceCandidate */
class PlaceCandidateResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'dataset' => $this->dataset,
            'name' => $this->name,
            'kana' => $this->kana,
            'address' => $this->address,
            'category' => $this->category,
            'tel' => $this->tel,
            'url' => $this->url,
            'url2' => $this->url2,
            'description' => $this->description,
            'location' => ['latitude' => $this->location->latitude, 'longitude' => $this->location->longitude],
            'change_type' => $this->change_type,
            'review_status' => $this->review_status,
            'region' => $this->region ? ['name' => $this->region->name, 'slug' => $this->region->slug] : null,
            'distance_m' => $this->distance_m,
            'google_place_id' => $this->google_place_id,
            'place' => $this->place ? ['id' => $this->place->public_id, 'name' => $this->place->name] : null,
            'story' => $this->story_draft === null ? null : [
                'draft' => $this->story_draft,
                'notes' => $this->story_notes,
                'sources' => $this->story_sources,
                'written_by' => $this->story_written_by,
                'drafted_at' => $this->story_drafted_at,
            ],
            // 表示してよい写真だけ。ライセンスと撮影者は必ず一緒に表示する。
            'photos' => $this->photos->where('status', 'ok')->values()->map(fn ($photo): array => [
                // 保存済みなら自前のファイルを使う。
                'thumb_url' => $photo->media ? Storage::disk($photo->media->storage_disk)->url($photo->media->storage_path) : $photo->thumb_url,
                'page_url' => $photo->page_url,
                'width' => $photo->width,
                'height' => $photo->height,
                'license' => $photo->license,
                'license_url' => $photo->license_url,
                'artist' => $photo->artist,
                'source' => 'Wikimedia Commons',
            ])->all(),
            'first_seen_at' => $this->first_seen_at,
            'changed_at' => $this->changed_at,
            'removed_at' => $this->removed_at,
            'reviewed_at' => $this->reviewed_at,
        ];
    }
}
