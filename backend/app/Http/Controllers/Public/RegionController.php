<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Http\Resources\LabelResource;
use App\Models\Region;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class RegionController extends Controller
{
    /** 手動で選べる地域。公開中の場所が直接属する地域だけを返す。 */
    public function index(): AnonymousResourceCollection
    {
        return LabelResource::collection(
            Region::query()->whereHas('places', fn (Builder $q) => $q->published())->orderBy('id')->get(),
        );
    }
}
