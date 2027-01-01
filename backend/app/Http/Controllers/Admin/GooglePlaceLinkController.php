<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Place;
use App\Models\PlaceCandidate;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * MIKKE の場所・候補と Google の place_id を結び付ける。
 * place_id はブラウザで Google を検索して管理者が確かめたものを受け取る。
 */
class GooglePlaceLinkController extends Controller
{
    /** 結び付けの画面に出す一覧（公開中の場所と、紹介エリア近くの候補）。 */
    public function index(): JsonResponse
    {
        $places = Place::query()->where('status', '<>', 'archived')->orderBy('name')->get()
            ->map(fn (Place $place): array => [
                'kind' => 'place',
                'id' => $place->public_id,
                'name' => $place->name,
                'address' => $place->address,
                'location' => ['latitude' => $place->location->latitude, 'longitude' => $place->location->longitude],
                'google_place_id' => $place->google_place_id,
            ]);

        $candidates = PlaceCandidate::query()
            ->whereNotNull('region_id')->whereNull('removed_at')->where('review_status', '<>', 'rejected')
            ->orderBy('distance_m')->get()
            ->map(fn (PlaceCandidate $candidate): array => [
                'kind' => 'candidate',
                'id' => (string) $candidate->id,
                'name' => $candidate->name,
                'address' => $candidate->address,
                'location' => ['latitude' => $candidate->location->latitude, 'longitude' => $candidate->location->longitude],
                'google_place_id' => $candidate->google_place_id,
            ]);

        return response()->json(['data' => [...$places, ...$candidates]]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'kind' => ['required', Rule::in(['place', 'candidate'])],
            'id' => ['required', 'string', 'max:64'],
            // null で結び付けを外す。
            'google_place_id' => ['present', 'nullable', 'string', 'max:255', 'regex:/^[A-Za-z0-9_-]+$/'],
        ]);

        $model = $data['kind'] === 'place'
            ? Place::where('public_id', $data['id'])->first()
            : (ctype_digit($data['id']) ? PlaceCandidate::find((int) $data['id']) : null);

        abort_if($model === null, 404);
        $model->forceFill(['google_place_id' => $data['google_place_id']])->save();

        return response()->json(['data' => ['google_place_id' => $model->google_place_id]]);
    }
}
