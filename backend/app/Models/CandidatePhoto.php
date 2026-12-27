<?php

namespace App\Models;

use App\Casts\AsPreciseDateTime;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CandidatePhoto extends Model
{
    protected $guarded = ['id'];

    /** @return BelongsTo<PlaceCandidate, $this> */
    public function candidate(): BelongsTo
    {
        return $this->belongsTo(PlaceCandidate::class, 'place_candidate_id');
    }

    protected function casts(): array
    {
        return ['fetched_at' => AsPreciseDateTime::class];
    }
}
