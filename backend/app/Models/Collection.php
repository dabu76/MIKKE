<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasVersion4Uuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/** 運営がテーマで選んだコンテンツのまとまり。 */
#[Fillable(['organization_id', 'title', 'summary', 'cover_media_id', 'is_featured', 'sort_order', 'status'])]
class Collection extends Model
{
    use HasVersion4Uuids;

    public const STATUS_PUBLISHED = 'published';

    /** @return list<string> */
    public function uniqueIds(): array
    {
        return ['public_id'];
    }

    /**
     * 公開中で、見せられるコンテンツが1件以上あるもの。
     *
     * @param  Builder<Collection>  $query
     */
    public function scopePubliclyVisible(Builder $query): void
    {
        $query->where($this->qualifyColumn('status'), self::STATUS_PUBLISHED)
            ->whereHas('contents', fn (Builder $q) => $q->publiclyVisible());
    }

    /** @return BelongsToMany<Content, $this> */
    public function contents(): BelongsToMany
    {
        return $this->belongsToMany(Content::class, 'collection_contents')->withPivot('sort_order');
    }

    /** @return BelongsTo<Media, $this> */
    public function cover(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'cover_media_id');
    }

    protected function casts(): array
    {
        return ['is_featured' => 'boolean', 'sort_order' => 'integer'];
    }
}
