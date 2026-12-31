<?php

namespace App\Queries;

use App\Models\Place;
use App\Models\Region;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Database\Eloquent\Builder;

class PublicPlaceQuery
{
    /** 新しく登録された順。カーソルに内部IDを含めないよう、同順位は公開IDで決める。 */
    public function paginate(int $limit, ?string $pattern, ?string $category, ?string $region): CursorPaginator
    {
        return Place::query()->published()
            ->with(['region', 'types', 'media'])
            ->when($pattern, fn (Builder $q) => $q->where(fn (Builder $w) => $w
                ->whereLike('name', $pattern)
                ->orWhereLike('description', $pattern)
                ->orWhereLike('address', $pattern)))
            // 場所自体はカテゴリを持たないため、そのカテゴリの公開コンテンツがある場所に絞る。
            ->when($category, fn (Builder $q) => $q->whereHas('contents', fn (Builder $c) => $c
                ->publiclyVisible()
                ->whereHas('categories', fn (Builder $k) => $k->where('slug', $category))))
            ->when($region, fn (Builder $q) => $q->whereIn('region_id', Region::idsWithDescendants($region)))
            ->orderByDesc('created_at')
            ->orderByDesc('public_id')
            ->cursorPaginate($limit);
    }

    public function find(string $publicId): Place
    {
        return Place::query()->published()
            ->with(['region', 'types', 'media'])
            ->where('public_id', $publicId)
            ->firstOrFail();
    }
}
