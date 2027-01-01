<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Supabase 上で動かすときだけ、public のすべてのテーブルで RLS を有効にする（ポリシーなし＝Data API からは読めない）。
 * Laravel は postgres ロールで直接つなぐため RLS の影響を受けない。
 * Supabase かどうかは auth スキーマがあるかで判断する（ローカル・CI の PostgreSQL では何もしない）。
 * これ以降にテーブルを増やすマイグレーションでも、同じように RLS を有効にすること。
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! $this->onSupabase()) {
            return;
        }

        // 自分が持っているテーブルだけ。PostGIS の spatial_ref_sys などは拡張の持ち物で変更できない。
        $tables = DB::table('pg_tables')->where('schemaname', 'public')
            ->whereRaw('tableowner = current_user')->pluck('tablename');
        foreach ($tables as $table) {
            DB::statement('alter table public."'.str_replace('"', '""', $table).'" enable row level security');
        }
    }

    public function down(): void
    {
        // RLS を外すと Data API から読めるようになるため、戻さない。
    }

    private function onSupabase(): bool
    {
        return (bool) DB::scalar("select exists (select 1 from pg_namespace where nspname = 'auth')");
    }
};
