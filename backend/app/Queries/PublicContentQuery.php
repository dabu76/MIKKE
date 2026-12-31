<?php

namespace App\Queries;

use App\Models\Content;
use App\Models\Place;
use App\Models\Region;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Database\Eloquent\Builder;

class PublicContentQuery
{
    /** 一覧カードに必要なリレーション。公開していない場所は含めない。 */
    public static function summaryRelations(): array
    {
        return [
            'cover', 'categories', 'regions',
            'places' => fn ($q) => $q->published()->with(['region', 'types', 'media']),
        ];
    }

    /** 最新公開日時の新しい順。カーソルに内部IDを含めないよう、同順位は公開IDで決める。 */
    public function paginate(
        int $limit,
        ?string $pattern = null,
        ?string $category = null,
        ?string $region = null,
        ?Place $place = null,
    ): CursorPaginator {
        $regionIds = $region === null ? null : Region::idsWithDescendants($region);

        return Content::query()->publiclyVisible()
            ->with(self::summaryRelations())
            ->when($place, fn (Builder $q) => $q->whereHas('places', fn (Builder $p) => $p->whereKey($place->getKey())))
            ->when($pattern, fn (Builder $q) => $q->where(fn (Builder $w) => $w
                ->whereLike('title', $pattern)
                ->orWhereLike('summary', $pattern)))
            ->when($category, fn (Builder $q) => $q->whereHas('categories', fn (Builder $k) => $k->where('slug', $category)))
            // 地域に直接紐づくもののほか、その地域にある公開中の場所のコンテンツも含める。
            ->when($regionIds !== null, fn (Builder $q) => $q->where(fn (Builder $w) => $w
                ->whereHas('regions', fn (Builder $r) => $r->whereIn('regions.id', $regionIds))
                ->orWhereHas('places', fn (Builder $p) => $p->published()->whereIn('region_id', $regionIds))))
            ->orderByDesc('last_published_at')
            ->orderByDesc('public_id')
            ->cursorPaginate($limit);
    }

    public function find(string $publicId): Content
    {
        return Content::query()->publiclyVisible()
            ->with([
                ...self::summaryRelations(), 'gallery', 'sections.media', 'sources',
            ])
            ->where('public_id', $publicId)
            ->firstOrFail();
    }
}
