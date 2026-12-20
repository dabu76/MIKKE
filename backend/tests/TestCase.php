<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    /**
     * RefreshDatabase は接続先の全テーブルを作り直す。設定キャッシュなどで開発DB（mikke）に
     * つながっていた場合に備え、テスト専用DB以外では何も実行せずに止める。
     */
    protected function refreshApplication(): void
    {
        parent::refreshApplication();

        $database = $this->app['config']->get('database.connections.'.$this->app['config']->get('database.default').'.database');

        if ($database !== 'mikke_test') {
            throw new RuntimeException("テストは mikke_test でのみ実行できます（現在の接続先: {$database}）。");
        }
    }
}
