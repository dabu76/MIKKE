<?php

namespace App\Queries;

use App\Models\Collection;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Database\Eloquent\Builder;

class PublicCollectionQuery
{
    public function featured(): ?Collection
    {
        return $this->visible()->where('is_featured', true)->first();
    }

    /** 特集を除くコレクションを、運営が決めた順で返す。 */
    public function paginate(int $limit): CursorPaginator
    {
        return $this->visible()->where('is_featured', false)
            ->orderBy('sort_order')
            ->orderBy('public_id')
            ->cursorPaginate($limit);
    }

    public function contents(string $publicId, int $limit): CursorPaginator
    {
        return Collection::query()->publiclyVisible()->where('public_id', $publicId)->firstOrFail()
            ->contents()
            ->publiclyVisible()
            ->with(PublicContentQuery::summaryRelations())
            ->orderBy('collection_contents.sort_order')
            ->orderBy('public_id')
            ->cursorPaginate($limit);
    }

    /** @return Builder<Collection> */
    private function visible(): Builder
    {
        return Collection::query()->publiclyVisible()->with([
            'cover',
            // カバー画像がないときの絵柄を決めるための、先頭のコンテンツ。
            'contents' => fn ($q) => $q->publiclyVisible()->with(PublicContentQuery::summaryRelations())
                ->orderBy('collection_contents.sort_order')->orderBy('public_id')->limit(1),
        ]);
    }
}
