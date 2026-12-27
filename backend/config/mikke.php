<?php

return [
    /*
     * 大阪市オープンデータ（マップナビおおさか）の施設情報。掲載情報が更新された翌日に自動で作り直される。
     * 一覧: https://www.city.osaka.lg.jp/toshikeikaku/page/0000250227.html
     */
    'osaka_city' => [
        'datasets' => [
            'landmarks' => env('OSAKA_LANDMARKS_CSV_URL', 'https://www.mapnavi.city.osaka.lg.jp/osakacity/osakacity/opendatafile/map_1/CSV/opendata_1008.csv'),
            'culture' => env('OSAKA_CULTURE_CSV_URL', 'https://www.mapnavi.city.osaka.lg.jp/osakacity/osakacity/opendatafile/map_1/CSV/opendata_1005.csv'),
        ],
        // 前回より行数がこの割合を下回ったら、取得の失敗とみなして何も変えない（大量の「削除」を防ぐ）。
        'min_ratio' => 0.5,
    ],
];
