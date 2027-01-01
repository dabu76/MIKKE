<?php

namespace App\Console\Commands;

use App\Models\Organization;
use App\Models\PlaceCandidate;
use App\Support\CandidatePublisher;
use Illuminate\Console\Command;
use JsonException;

/**
 * 選んだ候補をまとめて採用し、公開中の場所にする。
 * 候補の名前の一覧は database/curation/*.json（names）に書く。エリア外（地域が決まらない）の候補は飛ばす。
 * 例: php artisan mikke:publish-candidates
 */
class PublishCandidates extends Command
{
    protected $signature = 'mikke:publish-candidates {file?* : JSON files (default: database/curation/*.json)}';

    protected $description = 'Approve the listed candidates and publish them as places';

    public function handle(CandidatePublisher $publisher): int
    {
        $organization = Organization::query()->orderBy('id')->first();
        if ($organization === null) {
            $this->error('No organization. Run mikke:create-admin first.');

            return self::FAILURE;
        }

        $published = $skipped = 0;
        $missing = [];
        foreach ($this->argument('file') ?: glob(database_path('curation/*.json')) as $file) {
            try {
                $names = json_decode((string) @file_get_contents($file), true, flags: JSON_THROW_ON_ERROR)['names'] ?? [];
            } catch (JsonException $e) {
                $this->error("Cannot read {$file}: {$e->getMessage()}");

                return self::FAILURE;
            }

            foreach ($names as $name) {
                $candidate = PlaceCandidate::where('name', $name)->orderBy('id')->first();
                if ($candidate === null) {
                    $missing[] = $name;

                    continue;
                }
                if ($candidate->region_id === null) {
                    $this->warn("{$name}: outside the MIKKE areas, skipped");
                    $skipped++;

                    continue;
                }
                $candidate->update(['review_status' => 'approved', 'reviewed_at' => $candidate->reviewed_at ?? now()]);
                $place = $publisher->publish($candidate, $organization->id);
                $this->line("{$name} → place {$place->public_id}");
                $published++;
            }
        }

        if ($missing !== []) {
            $this->warn('Candidate not found: '.implode('、', $missing));
        }
        $this->info("Published {$published} places, skipped {$skipped}.");

        return self::SUCCESS;
    }
}
