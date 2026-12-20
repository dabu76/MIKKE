<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Http\Requests\ListContentsRequest;
use App\Http\Requests\ListPlacesRequest;
use App\Http\Resources\ContentSummaryResource;
use App\Http\Resources\CursorCollection;
use App\Http\Resources\PlaceResource;
use App\Queries\PublicContentQuery;
use App\Queries\PublicPlaceQuery;

class PlaceController extends Controller
{
    public function __construct(private readonly PublicPlaceQuery $places) {}

    public function index(ListPlacesRequest $request): CursorCollection
    {
        return new CursorCollection($this->places->paginate(
            $request->limit(),
            $request->searchPattern(),
            $request->validated('category'),
            $request->validated('region'),
        ), PlaceResource::class);
    }

    public function show(string $place): PlaceResource
    {
        return new PlaceResource($this->places->find($place));
    }

    public function contents(ListContentsRequest $request, PublicContentQuery $contents, string $place): CursorCollection
    {
        return new CursorCollection($contents->paginate(
            $request->limit(),
            $request->searchPattern(),
            $request->validated('category'),
            $request->validated('region'),
            $this->places->find($place),
        ), ContentSummaryResource::class);
    }
}
