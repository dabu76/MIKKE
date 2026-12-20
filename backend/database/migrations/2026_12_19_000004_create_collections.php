<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** トップ画面の特集・テーマ別コレクション（2026-12-13 議事録）。 */
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            CREATE TABLE collections (
                id              BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                public_id       UUID         NOT NULL UNIQUE DEFAULT gen_random_uuid(),
                organization_id BIGINT       NOT NULL REFERENCES organizations (id) ON DELETE RESTRICT,
                title           VARCHAR(255) NOT NULL,
                summary         TEXT,
                cover_media_id  BIGINT       REFERENCES media (id) ON DELETE SET NULL,
                is_featured     BOOLEAN      NOT NULL DEFAULT FALSE,
                sort_order      INTEGER      NOT NULL DEFAULT 0,
                status          VARCHAR(20)  NOT NULL DEFAULT 'draft'
                                CHECK (status IN ('draft', 'published', 'archived')),
                created_at      TIMESTAMPTZ  NOT NULL DEFAULT now(),
                updated_at      TIMESTAMPTZ  NOT NULL DEFAULT now()
            );
            -- 公開中の特集は1件まで。
            CREATE UNIQUE INDEX uq_collections_one_featured ON collections (is_featured) WHERE is_featured AND status = 'published';
            CREATE INDEX idx_collections_list ON collections (status, sort_order, public_id);
            CREATE INDEX idx_collections_org ON collections (organization_id);
            CREATE INDEX idx_collections_cover ON collections (cover_media_id);

            CREATE TABLE collection_contents (
                collection_id BIGINT  NOT NULL REFERENCES collections (id) ON DELETE CASCADE,
                content_id    BIGINT  NOT NULL REFERENCES contents (id) ON DELETE CASCADE,
                sort_order    INTEGER NOT NULL DEFAULT 0,
                PRIMARY KEY (collection_id, content_id)
            );
            CREATE INDEX idx_collection_contents_content ON collection_contents (content_id);
            SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP TABLE IF EXISTS collection_contents; DROP TABLE IF EXISTS collections;');
    }
};
