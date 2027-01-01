<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * 候補の写真。いまは Wikimedia Commons の自由ライセンス写真だけを扱う。
 * ライセンス・撮影者は Commons から取得した値をそのまま保存し、表示時に必ず出す。
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            CREATE TABLE candidate_photos (
                id                 BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                place_candidate_id BIGINT       NOT NULL REFERENCES place_candidates (id) ON DELETE CASCADE,
                source             VARCHAR(50)  NOT NULL DEFAULT 'wikimedia-commons',
                file_title         VARCHAR(255) NOT NULL,
                sort_order         SMALLINT     NOT NULL DEFAULT 0,
                status             VARCHAR(20)  NOT NULL DEFAULT 'pending'
                                   CHECK (status IN ('pending', 'ok', 'missing', 'not_free')),
                page_url           TEXT,
                image_url          TEXT,
                thumb_url          TEXT,
                width              INTEGER,
                height             INTEGER,
                license            VARCHAR(100),
                license_url        TEXT,
                artist             VARCHAR(500),
                fetched_at         TIMESTAMPTZ,
                created_at         TIMESTAMPTZ  NOT NULL DEFAULT now(),
                updated_at         TIMESTAMPTZ  NOT NULL DEFAULT now(),
                UNIQUE (place_candidate_id, file_title)
            );
            SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP TABLE IF EXISTS candidate_photos;');
    }
};
