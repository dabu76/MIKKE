<?php

namespace App\Queries;

use App\Models\Place;
use App\Support\GeoPoint;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class NearbyPlaceQuery
{
    /**
     * 半径内で、見せられるコンテンツのある公開中の場所を近い順に返す。
     * distance_m 属性に起点からの距離（メートル）が入る。
     *
     * @return Collection<int, Place>
     */
    public function get(GeoPoint $origin, int $radiusM, int $limit, ?string $category): Collection
    {
        $point = $origin->toEwkt();
        $visible = fn ($q) => $q->publiclyVisible()
            ->when($category, fn ($c) => $c->whereHas('categories', fn (Builder $k) => $k->where('slug', $category)));

        return Place::query()->published()
            ->select('places.*')
            ->selectRaw('ST_Distance(location, ?::geography) AS distance_m', [$point])
            ->whereRaw('ST_DWithin(location, ?::geography, ?)', [$point, $radiusM])
            ->whereHas('contents', $visible)
            ->with([
                'region', 'types', 'media',
                'contents' => fn ($q) => $visible($q)->with(PublicContentQuery::summaryRelations())
                    ->orderByDesc('last_published_at')->orderByDesc('contents.public_id'),
            ])
            ->orderBy('distance_m')
            ->orderBy('public_id')
            ->limit($limit)
            ->get();
    }
}
