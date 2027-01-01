<?php

namespace App\Models;

use App\Casts\AsGeoPoint;
use App\Casts\AsPreciseDateTime;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasVersion4Uuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable([
    'region_id', 'created_by_organization_id', 'managing_organization_id',
    'operator_name', 'name', 'description', 'address', 'location', 'status',
])]
class Place extends Model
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

    /** @param Builder<Place> $query */
    public function scopePublished(Builder $query): void
    {
        $query->where($this->qualifyColumn('status'), self::STATUS_PUBLISHED);
    }

    /** @return BelongsTo<Region, $this> */
    public function region(): BelongsTo
    {
        return $this->belongsTo(Region::class);
    }

    /** @return BelongsToMany<PlaceType, $this> */
    public function types(): BelongsToMany
    {
        return $this->belongsToMany(PlaceType::class, 'place_type_assignments')->orderBy('place_types.id');
    }

    /** 保存してある写真（並び順どおり）。 */
    /** @return BelongsToMany<Media, $this> */
    public function media(): BelongsToMany
    {
        return $this->belongsToMany(Media::class, 'place_media')
            ->withPivot('sort_order')->orderByPivot('sort_order')->orderBy('media.id');
    }

    /** @return BelongsToMany<Content, $this> */
    public function contents(): BelongsToMany
    {
        return $this->belongsToMany(Content::class, 'content_places');
    }

    protected function casts(): array
    {
        return [
            'location' => AsGeoPoint::class,
            'created_at' => AsPreciseDateTime::class,
        ];
    }
}
