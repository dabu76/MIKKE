<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Http\Requests\ListContentsRequest;
use App\Http\Resources\ContentDetailResource;
use App\Http\Resources\ContentSummaryResource;
use App\Http\Resources\CursorCollection;
use App\Queries\PublicContentQuery;

class ContentController extends Controller
{
    public function __construct(private readonly PublicContentQuery $contents) {}

    public function index(ListContentsRequest $request): CursorCollection
    {
        return new CursorCollection($this->contents->paginate(
            $request->limit(),
            $request->searchPattern(),
            $request->validated('category'),
            $request->validated('region'),
        ), ContentSummaryResource::class);
    }

    public function show(string $content): ContentDetailResource
    {
        return new ContentDetailResource($this->contents->find($content));
    }
}
