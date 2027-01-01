<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * 写真の元の画像 URL（Commons などの直接リンク）を持つ。
 * 本番（Supabase）ではファイルを置かず、storage_disk = 'remote' の行でこの URL を表示する（ADR-018）。
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('alter table media add column remote_url varchar(1000)');
    }

    public function down(): void
    {
        DB::statement('alter table media drop column remote_url');
    }
};
