<?php

namespace App\Models;

use App\Casts\AsPreciseDateTime;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasVersion4Uuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'owner_organization_id', 'created_by_user_id', 'title', 'summary', 'status',
    'available_from', 'available_until', 'first_published_at', 'last_published_at',
])]
class Content extends Model
{
    use HasVersion4Uuids;

    public const STATUS_DRAFT = 'draft';

    public const STATUS_PUBLISHED = 'published';

    public const STATUS_ARCHIVED = 'archived';

    /** @return list<string> */
    public function uniqueIds(): array
    {
        return ['public_id'];
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    /**
     * 旅行者に見せてよいコンテンツ: 公開済み、かつ公開期間内（開始は含み、終了は含まない）。
     * 公開日時のない行は公開処理を経ていないため対象外とする。
     *
     * @param  Builder<Content>  $query
     */
    public function scopePubliclyVisible(Builder $query): void
    {
        $now = now()->utc()->format(AsPreciseDateTime::FORMAT);

        $query->where($this->qualifyColumn('status'), self::STATUS_PUBLISHED)
            ->whereNotNull($this->qualifyColumn('last_published_at'))
            ->where(fn (Builder $q) => $q
                ->whereNull($this->qualifyColumn('available_from'))
                ->orWhere($this->qualifyColumn('available_from'), '<=', $now))
            ->where(fn (Builder $q) => $q
                ->whereNull($this->qualifyColumn('available_until'))
                ->orWhere($this->qualifyColumn('available_until'), '>', $now));
    }

    /** @return HasMany<ContentSection, $this> */
    public function sections(): HasMany
    {
        return $this->hasMany(ContentSection::class)->orderBy('sort_order')->orderBy('id');
    }

    /** @return BelongsToMany<Place, $this> */
    public function places(): BelongsToMany
    {
        return $this->belongsToMany(Place::class, 'content_places')->orderBy('places.id');
    }

    /** @return BelongsToMany<Region, $this> */
    public function regions(): BelongsToMany
    {
        return $this->belongsToMany(Region::class, 'content_regions')->orderBy('regions.id');
    }

    /** @return BelongsToMany<Category, $this> */
    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class, 'content_categories')
            ->orderBy('categories.sort_order')->orderBy('categories.id');
    }

    /** @return BelongsToMany<ContentSource, $this> */
    public function sources(): BelongsToMany
    {
        return $this->belongsToMany(ContentSource::class, 'content_source_links')->orderBy('content_sources.id');
    }

    /** @return BelongsToMany<Media, $this> */
    public function media(): BelongsToMany
    {
        return $this->belongsToMany(Media::class, 'content_media')
            ->withPivot(['role', 'sort_order'])->orderByPivot('sort_order')->orderBy('media.id');
    }

    /** @return BelongsToMany<Media, $this> */
    public function cover(): BelongsToMany
    {
        return $this->media()->wherePivot('role', 'cover');
    }

    /** @return BelongsToMany<Media, $this> */
    public function gallery(): BelongsToMany
    {
        return $this->media()->wherePivot('role', 'gallery');
    }

    protected function casts(): array
    {
        return array_fill_keys([
            'available_from', 'available_until', 'first_published_at', 'last_published_at',
        ], AsPreciseDateTime::class);
    }
}
