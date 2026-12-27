<?php

namespace App\Models;

use App\Casts\AsGeoPoint;
use App\Casts\AsPreciseDateTime;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PlaceCandidate extends Model
{
    public const REVIEW_STATUSES = ['pending', 'approved', 'held', 'rejected'];

    protected $guarded = ['id'];

    /** @return BelongsTo<Place, $this> */
    public function place(): BelongsTo
    {
        return $this->belongsTo(Place::class);
    }

    /** @return HasMany<CandidatePhoto, $this> */
    public function photos(): HasMany
    {
        return $this->hasMany(CandidatePhoto::class)->orderBy('sort_order')->orderBy('id');
    }

    /** @return BelongsTo<Region, $this> */
    public function region(): BelongsTo
    {
        return $this->belongsTo(Region::class);
    }

    protected function casts(): array
    {
        return [
            'location' => AsGeoPoint::class,
            'first_seen_at' => AsPreciseDateTime::class,
            'last_seen_at' => AsPreciseDateTime::class,
            'changed_at' => AsPreciseDateTime::class,
            'removed_at' => AsPreciseDateTime::class,
            'reviewed_at' => AsPreciseDateTime::class,
            'story_sources' => 'array',
            'story_drafted_at' => AsPreciseDateTime::class,
        ];
    }
}
