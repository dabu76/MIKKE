<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * 場所の写真。ファイルは自前のストレージに保存し、media に撮影者・ライセンス・出典を持つ。
 * （Google の写真は保存できないため、ここには入れない。）
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            CREATE TABLE place_media (
                place_id   BIGINT  NOT NULL REFERENCES places (id) ON DELETE CASCADE,
                media_id   BIGINT  NOT NULL REFERENCES media (id) ON DELETE RESTRICT,
                sort_order INTEGER NOT NULL DEFAULT 0,
                PRIMARY KEY (place_id, media_id)
            );
            CREATE INDEX idx_place_media_media ON place_media (media_id);

            -- Commons の写真を保存したら、その media を指す。
            ALTER TABLE candidate_photos ADD COLUMN media_id BIGINT REFERENCES media (id) ON DELETE SET NULL;
            SQL);
    }

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
            ALTER TABLE candidate_photos DROP COLUMN media_id;
            DROP TABLE IF EXISTS place_media;
            SQL);
    }
};
