<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** 候補に、紹介文の下書き（出典つき）を持たせる。公開前に管理者が確認する。 */
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            ALTER TABLE place_candidates
                ADD COLUMN story_draft      TEXT,
                ADD COLUMN story_notes      TEXT,
                ADD COLUMN story_sources    JSONB NOT NULL DEFAULT '[]'::jsonb,
                ADD COLUMN story_written_by VARCHAR(255),
                ADD COLUMN story_drafted_at TIMESTAMPTZ;
            SQL);
    }

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
            ALTER TABLE place_candidates
                DROP COLUMN story_draft, DROP COLUMN story_notes, DROP COLUMN story_sources,
                DROP COLUMN story_written_by, DROP COLUMN story_drafted_at;
            SQL);
    }
};
