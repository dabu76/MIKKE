<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/** Featureテスト用DBを作る。既にあれば何もしない。既存DBの中身には触れない。 */
class CreateTestDatabase extends Command
{
    public const DATABASE = 'mikke_test';

    protected $signature = 'mikke:create-test-db';

    protected $description = 'Create the mikke_test database used by feature tests (no-op if it exists)';

    public function handle(): int
    {
        if ($this->laravel->isProduction()) {
            $this->error('Not available in production.');

            return self::FAILURE;
        }

        if (DB::selectOne('SELECT 1 FROM pg_database WHERE datname = ?', [self::DATABASE])) {
            $this->info(self::DATABASE.' already exists.');

            return self::SUCCESS;
        }

        DB::statement('CREATE DATABASE '.self::DATABASE." ENCODING 'UTF8' TEMPLATE template0");
        $this->info(self::DATABASE.' created.');

        return self::SUCCESS;
    }
}
