<?php

namespace App\Console\Commands;

use App\Models\CandidatePhoto;
use App\Models\PlaceCandidate;
use Illuminate\Console\Command;
use JsonException;

/**
 * database/drafts/*.json の紹介文の下書きを、名前が一致する候補に入れる。
 * 例: php artisan mikke:load-story-drafts
 */
class LoadStoryDrafts extends Command
{
    protected $signature = 'mikke:load-story-drafts {file?* : JSON files (default: database/drafts/*.json)}';

    protected $description = 'Attach story drafts to collected place candidates';

    public function handle(): int
    {
        $files = $this->argument('file') ?: glob(database_path('drafts/*.json'));
        $loaded = 0;
        $missing = [];

        foreach ($files as $file) {
            try {
                $data = json_decode((string) @file_get_contents($file), true, flags: JSON_THROW_ON_ERROR);
            } catch (JsonException $e) {
                $this->error("Cannot read {$file}: {$e->getMessage()}");

                return self::FAILURE;
            }

            foreach ($data['drafts'] ?? [] as $draft) {
                $candidates = PlaceCandidate::where('source', $data['source'])->where('name', $draft['name']);
                foreach ((clone $candidates)->pluck('id') as $id) {
                    $this->attachPhotos($id, $draft['photos'] ?? []);
                }
                $updated = $candidates
                    ->update([
                        'story_draft' => $draft['story'],
                        'story_notes' => $draft['notes'] ?? null,
                        'story_sources' => json_encode($draft['sources'] ?? [], JSON_UNESCAPED_UNICODE),
                        'story_written_by' => $data['written_by'] ?? null,
                        'story_drafted_at' => now(),
                    ]);
                $updated > 0 ? $loaded++ : $missing[] = $draft['name'];
            }
        }

        $this->info("Loaded {$loaded} story drafts.");
        if ($missing !== []) {
            $this->warn('No candidate found for: '.implode(', ', $missing));
        }

        return self::SUCCESS;
    }

    /**
     * 写真の候補（Commons のファイル名）を登録する。ライセンス等は mikke:fetch-commons-photos が取得する。
     *
     * @param  list<string>  $titles
     */
    private function attachPhotos(int $candidateId, array $titles): void
    {
        foreach (array_values($titles) as $order => $title) {
            $title = str_starts_with($title, 'File:') ? $title : 'File:'.$title;
            CandidatePhoto::firstOrCreate(
                ['place_candidate_id' => $candidateId, 'file_title' => $title],
                ['sort_order' => $order],
            );
        }
    }
}
