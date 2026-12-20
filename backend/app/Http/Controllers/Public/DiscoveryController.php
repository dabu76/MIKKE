<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Http\Requests\NearbyRequest;
use App\Http\Resources\ContentSummaryResource;
use App\Http\Resources\PlaceResource;
use App\Models\Place;
use App\Queries\NearbyPlaceQuery;
use Illuminate\Http\JsonResponse;

class DiscoveryController extends Controller
{
    /** 受け取った座標は検索にだけ使い、保存しない。 */
    public function nearby(NearbyRequest $request, NearbyPlaceQuery $query): JsonResponse
    {
        $places = $query->get($request->origin(), $request->radius(), $request->limit(), $request->validated('category'));

        return response()->json([
            'data' => $places->map(fn (Place $place): array => [
                'distance_m' => (int) round((float) $place->distance_m),
                'place' => new PlaceResource($place),
                'contents' => ContentSummaryResource::collection($place->contents),
            ]),
            'meta' => ['radius_m' => $request->radius(), 'limit' => $request->limit()],
        ]);
    }
}
