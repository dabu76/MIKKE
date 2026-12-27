<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * 外部データから集めた場所の候補と、収集の実行記録。
 * 候補は公開データ（places）とは別に持ち、管理者が確認してから使う（2026-12-08の方針）。
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            CREATE TABLE import_runs (
                id             BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                source         VARCHAR(50)  NOT NULL,
                status         VARCHAR(20)  NOT NULL CHECK (status IN ('running', 'succeeded', 'failed')),
                fetched_count  INTEGER      NOT NULL DEFAULT 0,
                new_count      INTEGER      NOT NULL DEFAULT 0,
                changed_count  INTEGER      NOT NULL DEFAULT 0,
                removed_count  INTEGER      NOT NULL DEFAULT 0,
                error          TEXT,
                started_at     TIMESTAMPTZ  NOT NULL DEFAULT now(),
                finished_at    TIMESTAMPTZ
            );
            CREATE INDEX idx_import_runs_source ON import_runs (source, started_at DESC);

            CREATE TABLE place_candidates (
                id            BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                source        VARCHAR(50)  NOT NULL,
                dataset       VARCHAR(50)  NOT NULL,
                -- 元データにIDがないため、名称と所在地から作る。
                source_key    CHAR(40)     NOT NULL,
                name          VARCHAR(255) NOT NULL,
                kana          VARCHAR(255),
                address       VARCHAR(500),
                category      VARCHAR(100),
                tel           VARCHAR(255),
                url           TEXT,
                url2          TEXT,
                description   TEXT,
                location      geography(Point, 4326) NOT NULL,
                content_hash  CHAR(40)     NOT NULL,
                change_type   VARCHAR(20)  NOT NULL CHECK (change_type IN ('new', 'changed', 'removed')),
                review_status VARCHAR(20)  NOT NULL DEFAULT 'pending'
                              CHECK (review_status IN ('pending', 'approved', 'held', 'rejected')),
                -- 同じものと思われるMIKKEの場所、いちばん近いMIKKEの場所の地域と距離。
                place_id      BIGINT       REFERENCES places (id) ON DELETE SET NULL,
                region_id     BIGINT       REFERENCES regions (id) ON DELETE SET NULL,
                distance_m    INTEGER,
                first_seen_at TIMESTAMPTZ  NOT NULL DEFAULT now(),
                last_seen_at  TIMESTAMPTZ  NOT NULL DEFAULT now(),
                changed_at    TIMESTAMPTZ  NOT NULL DEFAULT now(),
                removed_at    TIMESTAMPTZ,
                reviewed_at   TIMESTAMPTZ,
                reviewed_by   BIGINT       REFERENCES users (id) ON DELETE SET NULL,
                created_at    TIMESTAMPTZ  NOT NULL DEFAULT now(),
                updated_at    TIMESTAMPTZ  NOT NULL DEFAULT now(),
                UNIQUE (source, source_key)
            );
            CREATE INDEX idx_place_candidates_review ON place_candidates (review_status, id);
            CREATE INDEX idx_place_candidates_region ON place_candidates (region_id);
            CREATE INDEX idx_place_candidates_location ON place_candidates USING GIST (location);
            SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP TABLE IF EXISTS place_candidates; DROP TABLE IF EXISTS import_runs;');
    }
};
