<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * 公開API用のID（UUID）。内部の連番IDは外部へ出さない（件数や登録順を推測させないため）。
 * 既存行にも gen_random_uuid() で値が入る。
 */
return new class extends Migration
{
    private const TABLES = ['places', 'contents'];

    public function up(): void
    {
        foreach (self::TABLES as $table) {
            DB::statement("ALTER TABLE {$table} ADD COLUMN public_id UUID NOT NULL DEFAULT gen_random_uuid()");
            DB::statement("ALTER TABLE {$table} ADD CONSTRAINT {$table}_public_id_unique UNIQUE (public_id)");
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $table) {
            DB::statement("ALTER TABLE {$table} DROP COLUMN public_id");
        }
    }
};
