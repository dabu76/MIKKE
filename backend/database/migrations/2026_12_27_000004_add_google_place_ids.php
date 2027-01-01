<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Google の place_id。Google Maps Platform の規約で保存が認められている唯一の値。
 * 写真などは保存せず、表示のたびにブラウザから Google に問い合わせる。
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            ALTER TABLE places ADD COLUMN google_place_id VARCHAR(255);
            ALTER TABLE place_candidates ADD COLUMN google_place_id VARCHAR(255);
            SQL);
    }

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
            ALTER TABLE places DROP COLUMN google_place_id;
            ALTER TABLE place_candidates DROP COLUMN google_place_id;
            SQL);
    }
};
