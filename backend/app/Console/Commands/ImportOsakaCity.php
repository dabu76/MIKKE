<?php

namespace App\Console\Commands;

use App\Imports\OsakaCityImporter;
use Illuminate\Console\Command;
use Throwable;

/**
 * 大阪市の施設情報を取り込む。毎日の自動実行（GitHub Actions）と、手元での実行の両方で使う。
 * 例: php artisan mikke:import-osaka --file=landmarks=opendata_1008.csv --file=culture=opendata_1005.csv
 */
class ImportOsakaCity extends Command
{
    protected $signature = 'mikke:import-osaka {--file=* : dataset=path to read a downloaded CSV instead of downloading it}';

    protected $description = 'Collect Osaka City facility data as candidates for review';

    public function handle(OsakaCityImporter $importer): int
    {
        $files = [];
        foreach ($this->option('file') as $option) {
            [$dataset, $path] = array_pad(explode('=', $option, 2), 2, '');
            if (! array_key_exists($dataset, config('mikke.osaka_city.datasets')) || $path === '') {
                $this->error("Use --file=landmarks=PATH or --file=culture=PATH ({$option})");

                return self::FAILURE;
            }
            $files[$dataset] = $path;
        }

        try {
            $run = $importer->run($files);
        } catch (Throwable $e) {
            $this->error('Import failed: '.$e->getMessage());

            return self::FAILURE;
        }

        $this->info(sprintf('Read %d rows: %d new, %d changed, %d removed.', $run->fetched_count, $run->new_count, $run->changed_count, $run->removed_count));

        return self::SUCCESS;
    }
}
