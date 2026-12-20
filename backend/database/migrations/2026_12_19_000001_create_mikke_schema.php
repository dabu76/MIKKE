<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * MIKKE のドメインテーブル一式（24テーブル + PostGIS拡張）。
 *
 * 定義の正本は db/schema/001_draft_schema.sql。geography型・部分一意インデックス・
 * UNIQUE NULLS NOT DISTINCT・CHECK制約などはBlueprintで表現しにくいため、SQLをそのまま実行する。
 * 設計が確定してスキーマを変更するときは、SQLを書き換えず新しいマイグレーションを追加すること。
 */
return new class extends Migration
{
    /** 作成順（依存先が先）。down() では逆順に削除する。 */
    private const TABLES = [
        'users',
        'organizations',
        'organization_members',
        'regions',
        'place_types',
        'places',
        'place_type_assignments',
        'categories',
        'contents',
        'content_places',
        'content_regions',
        'content_categories',
        'media',
        'content_media',
        'content_sections',
        'content_sources',
        'content_source_links',
        'visitor_sessions',
        'visitor_session_preferences',
        'recommendation_requests',
        'recommendation_events',
        'recommendation_feedback',
        'content_views',
        'activity_logs',
    ];

    public function up(): void
    {
        // 001_draft_schema.sql を手動適用済みのDB（開発中のmikke）では何もしない。
        if (Schema::hasTable('organizations') && Schema::hasTable('places')) {
            return;
        }

        $path = base_path('../db/schema/001_draft_schema.sql');

        if (! is_file($path)) {
            throw new RuntimeException("Schema file not found: {$path}");
        }

        // マイグレーション自体がトランザクション内で動くため、SQL側のBEGIN/COMMITは除く。
        $sql = preg_replace('/^\s*(BEGIN|COMMIT)\s*;\s*$/mi', '', file_get_contents($path));

        DB::unprepared($sql);
    }

    public function down(): void
    {
        foreach (array_reverse(self::TABLES) as $table) {
            DB::statement('DROP TABLE IF EXISTS "'.$table.'" CASCADE');
        }
        // postgis 拡張は他のDBオブジェクトにも影響し得るため削除しない。
    }
};
