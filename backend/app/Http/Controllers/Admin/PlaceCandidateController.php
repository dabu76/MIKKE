<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Middleware\EnsureAdmin;
use App\Http\Resources\Admin\PlaceCandidateResource;
use App\Http\Resources\CursorCollection;
use App\Models\ImportRun;
use App\Models\PlaceCandidate;
use App\Support\CandidatePublisher;
use App\Support\PublicCursor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** 集めた場所の候補の確認。初期は1組織で運用するため、候補は組織で分けていない。 */
class PlaceCandidateController extends Controller
{
    public function index(Request $request): CursorCollection
    {
        $filters = $request->validate([
            'review' => ['sometimes', Rule::in(PlaceCandidate::REVIEW_STATUSES)],
            'change' => ['sometimes', Rule::in(['new', 'changed', 'removed'])],
            'near' => ['sometimes', 'boolean'],
            'q' => ['sometimes', 'string', 'max:100'],
            'limit' => ['sometimes', 'integer', 'between:1,50'],
            'cursor' => ['sometimes', 'string', function (string $attribute, mixed $value, \Closure $fail): void {
                PublicCursor::isValid($value, ['id' => 'integer']) || $fail('The cursor is invalid.');
            }],
        ]);

        $query = PlaceCandidate::query()
            ->with(['region', 'place', 'photos.media'])
            ->where('review_status', $filters['review'] ?? 'pending')
            ->when($filters['change'] ?? null, fn ($q, string $change) => $q->where('change_type', $change))
            ->when($request->boolean('near'), fn ($q) => $q->whereNotNull('region_id'))
            ->when($filters['q'] ?? null, function ($q, string $text): void {
                $like = '%'.addcslashes($text, '%_\\').'%';
                $q->where(fn ($q) => $q->where('name', 'ilike', $like)->orWhere('kana', 'ilike', $like)->orWhere('address', 'ilike', $like));
            })
            ->orderByDesc('id');

        return new CursorCollection($query->cursorPaginate($filters['limit'] ?? 20), PlaceCandidateResource::class);
    }

    public function summary(): JsonResponse
    {
        $pending = PlaceCandidate::where('review_status', 'pending');
        $last = ImportRun::orderByDesc('id')->first();
        $lastSucceeded = ImportRun::where('status', 'succeeded')->orderByDesc('id')->first();

        return response()->json(['data' => [
            'pending' => [
                'total' => (clone $pending)->count(),
                'near' => (clone $pending)->whereNotNull('region_id')->count(),
                'new' => (clone $pending)->where('change_type', 'new')->count(),
                'changed' => (clone $pending)->where('change_type', 'changed')->count(),
                'removed' => (clone $pending)->where('change_type', 'removed')->count(),
            ],
            'last_run' => $last ? [
                'status' => $last->status,
                'started_at' => $last->started_at,
                'finished_at' => $last->finished_at,
                'fetched_count' => $last->fetched_count,
                'new_count' => $last->new_count,
                'changed_count' => $last->changed_count,
                'removed_count' => $last->removed_count,
                'error' => $last->error,
            ] : null,
            'last_succeeded_at' => $lastSucceeded?->finished_at,
        ]]);
    }

    public function review(Request $request, PlaceCandidate $candidate, CandidatePublisher $publisher): PlaceCandidateResource
    {
        // pending は「元に戻す」で使う。
        $data = $request->validate(['decision' => ['required', Rule::in(PlaceCandidate::REVIEW_STATUSES)]]);
        $undo = $data['decision'] === 'pending';

        $candidate->update([
            'review_status' => $data['decision'],
            'reviewed_at' => $undo ? null : now(),
            'reviewed_by' => $undo ? null : $request->user()->id,
        ]);

        // 採用したら、その候補を公開中の場所にする（元に戻しても作った場所は残す）。
        if ($data['decision'] === 'approved' && $candidate->region_id !== null) {
            $publisher->publish($candidate, $request->attributes->get(EnsureAdmin::ORGANIZATION)->id);
        }

        return new PlaceCandidateResource($candidate->load(['region', 'place', 'photos.media']));
    }
}
