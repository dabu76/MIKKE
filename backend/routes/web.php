<?php

use Illuminate\Support\Facades\Route;

// 本番では Vue のビルド結果（public/index.html）を返し、画面側のルーターに任せる。
// 開発中（index.html がない）は Vite（5173）で画面を開くので、Laravel の初期画面のまま。
// response()->file() は MIME 判定に fileinfo 拡張を使うため、中身を読んで text/html で返す。
Route::get('/{path?}', function () {
    $spa = public_path('index.html');
    if (! is_file($spa)) {
        return view('welcome');
    }

    return response((string) file_get_contents($spa), 200, [
        'Content-Type' => 'text/html; charset=UTF-8',
        'Cache-Control' => 'no-cache',
    ]);
})->where('path', '^(?!api/|up$|storage/).*$');
