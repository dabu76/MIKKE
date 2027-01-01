<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Middleware\EnsureAdmin;
use App\Http\Requests\Admin\UpdateContentRequest;
use App\Models\Content;
use App\Models\ContentSection;
use App\Models\ContentSource;
use App\Models\Place;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** 管理画面での記事の一覧・編集。自分の組織の記事だけを扱う。 */
class ContentController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $contents = Content::query()
            ->where('owner_organization_id', $this->organizationId($request))
            ->with('places:id,name')->withCount(['sections', 'sources'])
            ->orderBy('title')->get()
            ->map(fn (Content $content): array => [
                'id' => $content->public_id,
                'title' => $content->title,
                'status' => $content->status,
                'places' => $content->places->pluck('name')->all(),
                'paragraph_count' => $content->sections_count,
                'source_count' => $content->sources_count,
                'updated_at' => $content->updated_at?->toIso8601String(),
            ]);

        return response()->json(['data' => $contents]);
    }

    /** 新しい記事を下書きとして作る。本文は編集画面で書く。 */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'place_id' => ['nullable', 'uuid'],
        ]);
        $organizationId = $this->organizationId($request);
        $place = isset($data['place_id'])
            ? Place::where('public_id', $data['place_id'])->where('created_by_organization_id', $organizationId)->firstOrFail()
            : null;

        $content = Content::create([
            'owner_organization_id' => $organizationId,
            'created_by_user_id' => $request->user()->id,
            'title' => $data['title'],
            'status' => Content::STATUS_DRAFT,
        ]);
        if ($place !== null) {
            $content->places()->attach($place->id);
            $place->region_id && $content->regions()->attach($place->region_id);
        }

        return response()->json(['data' => $this->detail($content)], 201);
    }

    public function show(Request $request, Content $content): JsonResponse
    {
        $this->authorizeContent($request, $content);

        return response()->json(['data' => $this->detail($content)]);
    }

    public function update(UpdateContentRequest $request, Content $content): JsonResponse
    {
        $this->authorizeContent($request, $content);
        $data = $request->validated();

        DB::transaction(function () use ($content, $data, $request): void {
            $publishing = $data['status'] === Content::STATUS_PUBLISHED;
            $content->update([
                'title' => $data['title'],
                'summary' => $data['summary'] ?? null,
                'status' => $data['status'],
                // 公開するたびに最新公開日時を更新し、初回公開日時は最初の一度だけ入れる。
                'first_published_at' => $publishing ? ($content->first_published_at ?? now()) : $content->first_published_at,
                'last_published_at' => $publishing ? now() : $content->last_published_at,
            ]);

            // 本文の段落（text ブロック）を差し替える。画像などほかのブロックはそのまま残す。
            $content->sections()->where('block_type', 'text')->delete();
            foreach (array_values($data['paragraphs']) as $order => $body) {
                $content->sections()->create(['block_type' => 'text', 'body' => $body, 'sort_order' => $order]);
            }

            $organizationId = $this->organizationId($request);
            $sourceIds = [];
            foreach ($data['sources'] as $source) {
                $url = $source['url'] ?? null;
                $sourceIds[] = ContentSource::firstOrCreate(
                    ['organization_id' => $organizationId, 'source_type' => $url ? 'url' : 'other', 'url' => $url, 'title' => $source['title']],
                )->id;
            }
            $content->sources()->sync($sourceIds);
        });

        return response()->json(['data' => $this->detail($content->refresh())]);
    }

    /** @return array<string, mixed> */
    private function detail(Content $content): array
    {
        $content->load(['sections', 'sources', 'places:id,public_id,name']);

        return [
            'id' => $content->public_id,
            'title' => $content->title,
            'summary' => $content->summary,
            'status' => $content->status,
            'paragraphs' => $content->sections->where('block_type', 'text')
                ->map(fn (ContentSection $section): string => (string) $section->body)->values()->all(),
            'sources' => $content->sources->map(fn (ContentSource $source): array => [
                'title' => $source->title,
                'url' => $source->url,
            ])->all(),
            'places' => $content->places->map(fn (Place $place): array => ['id' => $place->public_id, 'name' => $place->name])->all(),
            'first_published_at' => $content->first_published_at?->toIso8601String(),
            'last_published_at' => $content->last_published_at?->toIso8601String(),
        ];
    }

    private function organizationId(Request $request): int
    {
        return $request->attributes->get(EnsureAdmin::ORGANIZATION)->id;
    }

    /** ほかの組織の記事は、あることも知らせない（404）。 */
    private function authorizeContent(Request $request, Content $content): void
    {
        abort_if($content->owner_organization_id !== $this->organizationId($request), 404);
    }
}
