<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Middleware\EnsureAdmin;
use App\Http\Requests\Admin\StorePlacePhotoRequest;
use App\Http\Resources\MediaResource;
use App\Models\Media;
use App\Models\Place;
use App\Support\MediaStore;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/** 場所の写真を管理画面からアップロード・削除する。 */
class PlacePhotoController extends Controller
{
    public function __construct(private readonly MediaStore $store) {}

    /** 写真をつける画面の一覧（公開中・下書きの場所と、いまの写真）。 */
    public function index(): JsonResponse
    {
        $places = Place::query()->where('status', '<>', Place::STATUS_ARCHIVED)
            ->with(['region', 'media'])->orderBy('name')->get()
            ->map(fn (Place $place): array => [
                'id' => $place->public_id,
                'name' => $place->name,
                'region' => $place->region?->name,
                'photos' => $place->media->map(fn (Media $media): array => [
                    'id' => $media->id,
                    ...(new MediaResource($media))->resolve(),
                ])->all(),
            ]);

        return response()->json(['data' => $places]);
    }

    public function store(StorePlacePhotoRequest $request, Place $place): JsonResponse
    {
        $file = $request->file('file');
        $license = $request->validated('license');

        $media = $this->store->store($file->getContent(), $file->extension() === 'jpg' ? 'jpg' : $file->extension(), [
            'organization_id' => $request->attributes->get(EnsureAdmin::ORGANIZATION)->id,
            'uploaded_by_user_id' => $request->user()->id,
            'attribution' => $request->validated('attribution'),
            'license_name' => match ($license) {
                'own' => 'MIKKE',
                'permission' => '許可を得て掲載',
                default => $license,
            },
            'source_url' => $request->validated('source_url'),
            'alt' => $request->validated('alt') ?? $place->name,
        ]);
        $this->store->attach($place, $media);

        return response()->json(['data' => ['id' => $media->id, ...(new MediaResource($media))->resolve()]], 201);
    }

    public function destroy(Request $request, Place $place, Media $media): Response
    {
        abort_unless($place->media()->whereKey($media->id)->exists(), 404);
        $this->store->detach($place, $media);

        return response()->noContent();
    }
}
