<?php

namespace App\Support;

use App\Models\CandidatePhoto;
use App\Models\Content;
use App\Models\ContentSource;
use App\Models\Place;
use App\Models\PlaceCandidate;
use App\Models\PlaceType;
use Illuminate\Support\Facades\DB;

/**
 * 採用した候補を、旅行者に見せる場所（places）にする。
 * - すでに既存の場所と対応している候補は、その場所をそのまま使う（新しく作らない）。
 * - 保存済みの Commons 写真は場所の写真にし、紹介文の下書きがあれば記事として公開する。
 * 何度呼んでも同じ場所を返す（候補に place_id を記録するため）。
 */
class CandidatePublisher
{
    /** 候補の種別 → 場所種別の slug。 */
    private const TYPES = [
        '神社' => 'shrine',
        '寺院' => 'temple',
        '図書館' => 'library',
        '史跡・文化財' => 'historic-building',
        '城郭' => 'historic-building',
    ];

    public function __construct(private readonly MediaStore $media) {}

    public function publish(PlaceCandidate $candidate, int $organizationId): Place
    {
        if ($candidate->place_id !== null) {
            return $candidate->place;
        }

        return DB::transaction(function () use ($candidate, $organizationId): Place {
            $place = Place::create([
                'region_id' => $candidate->region_id,
                'created_by_organization_id' => $organizationId,
                'name' => $candidate->name,
                'description' => $candidate->description,
                'address' => $candidate->address,
                'location' => $candidate->location,
                'status' => Place::STATUS_PUBLISHED,
            ]);
            if ($candidate->google_place_id) {
                $place->forceFill(['google_place_id' => $candidate->google_place_id])->save();
            }

            $type = PlaceType::where('slug', self::TYPES[$candidate->category] ?? '')->first();
            $type && $place->types()->attach($type->id);

            $candidate->photos()->whereNotNull('media_id')->with('media')->get()
                ->each(fn (CandidatePhoto $photo) => $photo->media && $this->media->attach($place, $photo->media));

            if (filled($candidate->story_draft)) {
                $this->publishStory($candidate, $place, $organizationId);
            }

            $candidate->update(['place_id' => $place->id]);

            return $place;
        });
    }

    /** 紹介文の下書き（空行で段落を分ける）を、その場所の記事として公開する。 */
    private function publishStory(PlaceCandidate $candidate, Place $place, int $organizationId): void
    {
        $paragraphs = array_values(array_filter(array_map('trim', preg_split('/\n\s*\n/u', $candidate->story_draft))));
        $first = preg_split('/(?<=。)/u', $paragraphs[0] ?? '', 2)[0] ?? '';

        $content = Content::create([
            'owner_organization_id' => $organizationId,
            'title' => $candidate->name,
            'summary' => mb_substr($first, 0, 200),
            'status' => Content::STATUS_PUBLISHED,
            'first_published_at' => now(),
            'last_published_at' => now(),
        ]);
        $content->places()->attach($place->id);
        $place->region_id && $content->regions()->attach($place->region_id);
        foreach ($paragraphs as $order => $body) {
            $content->sections()->create(['block_type' => 'text', 'body' => $body, 'sort_order' => $order]);
        }
        foreach ($candidate->story_sources ?? [] as $source) {
            if (empty($source['title'])) {
                continue;
            }
            $content->sources()->attach(ContentSource::firstOrCreate(
                ['organization_id' => $organizationId, 'source_type' => empty($source['url']) ? 'other' : 'url', 'url' => $source['url'] ?? null],
                ['title' => $source['title']],
            )->id);
        }
    }
}
