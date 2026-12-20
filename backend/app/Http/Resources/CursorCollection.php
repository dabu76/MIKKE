<?php

namespace App\Http\Resources;

use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;

/** 一覧の共通形式: data と meta { limit, next_cursor }。next_cursor が null なら終端。 */
class CursorCollection extends ResourceCollection
{
    /** @param class-string $collects */
    public function __construct(CursorPaginator $paginator, string $collects)
    {
        $this->collects = $collects;

        parent::__construct($paginator);
    }

    /** @return array<string, mixed> */
    public function paginationInformation(Request $request, array $paginated, array $default): array
    {
        return ['meta' => [
            'limit' => $paginated['per_page'],
            'next_cursor' => $paginated['next_cursor'],
        ]];
    }
}
