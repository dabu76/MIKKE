<?php

use App\Http\Controllers\Admin\ContentController as AdminContentController;
use App\Http\Controllers\Admin\GooglePlaceLinkController;
use App\Http\Controllers\Admin\PlaceCandidateController;
use App\Http\Controllers\Admin\PlacePhotoController;
use App\Http\Controllers\Admin\SessionController;
use App\Http\Controllers\Public\CategoryController;
use App\Http\Controllers\Public\CollectionController;
use App\Http\Controllers\Public\ContentController;
use App\Http\Controllers\Public\DiscoveryController;
use App\Http\Controllers\Public\PlaceController;
use App\Http\Controllers\Public\RegionController;
use App\Http\Middleware\EnsureAdmin;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| MIKKE API (/api/v1)
|--------------------------------------------------------------------------
| 旅行者向けは公開済みデータのみ、管理者向けは /admin 配下で認証必須（Cookieのセッション）。
*/

Route::get('/health', function () {
    $database = false;
    $postgis = false;

    try {
        $database = DB::selectOne('select 1 as ok') !== null;
        $postgis = DB::scalar('select postgis_version()') !== null;
    } catch (Throwable) {
        // 内部のエラー内容はクライアントへ出さない。
    }

    $ok = $database && $postgis;

    return response()->json([
        'status' => $ok ? 'ok' : 'degraded',
        'database' => $database,
        'postgis' => $postgis,
    ], $ok ? 200 : 503);
});

// {place}・{content}・{collection} は公開ID（UUID）。形式が違うURLは404になる。
Route::get('/categories', [CategoryController::class, 'index']);
Route::get('/regions', [RegionController::class, 'index']);
Route::get('/discovery/nearby', [DiscoveryController::class, 'nearby']);
Route::get('/collections', [CollectionController::class, 'index']);
Route::get('/collections/featured', [CollectionController::class, 'featured']);
Route::get('/collections/{collection}/contents', [CollectionController::class, 'contents'])->whereUuid('collection');
Route::get('/places', [PlaceController::class, 'index']);
Route::get('/places/{place}', [PlaceController::class, 'show'])->whereUuid('place');
Route::get('/places/{place}/contents', [PlaceController::class, 'contents'])->whereUuid('place');
Route::get('/contents', [ContentController::class, 'index']);
Route::get('/contents/{content}', [ContentController::class, 'show'])->whereUuid('content');

// 管理者向け。web グループで、セッションとCSRF対策を有効にする。
Route::prefix('admin')->middleware('web')->group(function () {
    Route::post('/login', [SessionController::class, 'store'])->middleware('throttle:admin-login');

    Route::middleware(EnsureAdmin::class)->group(function () {
        Route::get('/me', [SessionController::class, 'show']);
        Route::post('/logout', [SessionController::class, 'destroy']);

        Route::get('/candidates', [PlaceCandidateController::class, 'index']);
        Route::get('/candidates/summary', [PlaceCandidateController::class, 'summary']);
        Route::get('/place-photos', [PlacePhotoController::class, 'index']);
        Route::post('/places/{place}/photos', [PlacePhotoController::class, 'store'])->whereUuid('place');
        Route::delete('/places/{place}/photos/{media}', [PlacePhotoController::class, 'destroy'])->whereUuid('place')->whereNumber('media');
        Route::get('/google-places', [GooglePlaceLinkController::class, 'index']);
        Route::post('/google-places', [GooglePlaceLinkController::class, 'store']);
        Route::post('/candidates/{candidate}/review', [PlaceCandidateController::class, 'review'])->whereNumber('candidate');
        Route::get('/contents', [AdminContentController::class, 'index']);
        Route::post('/contents', [AdminContentController::class, 'store']);
        Route::get('/contents/{content}', [AdminContentController::class, 'show'])->whereUuid('content');
        Route::put('/contents/{content}', [AdminContentController::class, 'update'])->whereUuid('content');
    });
});
