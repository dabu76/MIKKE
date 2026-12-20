<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** 本文ブロック（text / image / quote）。 */
#[Fillable(['content_id', 'block_type', 'body', 'media_id', 'sort_order'])]
class ContentSection extends Model
{
    /** @return BelongsTo<Media, $this> */
    public function media(): BelongsTo
    {
        return $this->belongsTo(Media::class);
    }
}
