<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Http\Requests\ListCollectionContentsRequest;
use App\Http\Requests\ListCollectionsRequest;
use App\Http\Resources\CollectionResource;
use App\Http\Resources\ContentSummaryResource;
use App\Http\Resources\CursorCollection;
use App\Queries\PublicCollectionQuery;
use Illuminate\Http\JsonResponse;

class CollectionController extends Controller
{
    public function __construct(private readonly PublicCollectionQuery $collections) {}

    /** 特集がないときは data が null。 */
    public function featured(): JsonResponse
    {
        $featured = $this->collections->featured();

        return response()->json(['data' => $featured ? new CollectionResource($featured) : null]);
    }

    public function index(ListCollectionsRequest $request): CursorCollection
    {
        return new CursorCollection($this->collections->paginate($request->limit()), CollectionResource::class);
    }

    public function contents(ListCollectionContentsRequest $request, string $collection): CursorCollection
    {
        return new CursorCollection(
            $this->collections->contents($collection, $request->limit()),
            ContentSummaryResource::class,
        );
    }
}
