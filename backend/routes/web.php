<?php

use Illuminate\Support\Facades\Route;

// 本番では Vue のビルド結果（public/index.html）を返し、画面側のルーターに任せる。
// 開発中（index.html がない）は Vite（5173）で画面を開くので、Laravel の初期画面のまま。
Route::get('/{path?}', function () {
    $spa = public_path('index.html');

    return is_file($spa) ? response()->file($spa, ['Cache-Control' => 'no-cache']) : view('welcome');
})->where('path', '^(?!api/|up$|storage/).*$');
