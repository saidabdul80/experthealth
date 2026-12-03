<?php

namespace App\Http\Controllers\Api\Admin;

use App\Enums\KnowledgeStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\KnowledgeDocumentRequest;
use App\Http\Resources\KnowledgeDocumentResource;
use App\Models\KnowledgeDocument;
use App\Services\AuditLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class KnowledgeDocumentController extends Controller
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', KnowledgeDocument::class);

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::enum(KnowledgeStatus::class)],
        ]);
        $search = trim((string) ($filters['search'] ?? ''));

        return KnowledgeDocumentResource::collection(KnowledgeDocument::query()
            ->select(['id', 'title', 'source_url', 'source_version', 'status', 'created_by', 'reviewed_by', 'reviewed_at', 'review_notes', 'created_at', 'updated_at'])
            ->with(['creator', 'reviewer'])
            ->withCount('chunks')
            ->when($filters['status'] ?? null, fn (Builder $query, string $status): Builder => $query->where('status', $status))
            ->when($search !== '', fn (Builder $query): Builder => $query->whereLike('title', '%'.addcslashes($search, '%_\\').'%'))
            ->latest('id')
            ->paginate(12)
            ->withQueryString());
    }

    public function store(KnowledgeDocumentRequest $request): JsonResponse
    {
        Gate::authorize('create', KnowledgeDocument::class);

        $document = KnowledgeDocument::create([
            ...$this->attributes($request),
            'status' => KnowledgeStatus::Draft,
            'created_by' => $request->user()->id,
        ]);

        $this->audit->record($request->user(), 'knowledge.created', $document);

        return $this->resource($document)->response()->setStatusCode(201);
    }

    public function show(KnowledgeDocument $document): KnowledgeDocumentResource
    {
        Gate::authorize('view', $document);

        return $this->resource($document);
    }

    public function update(KnowledgeDocumentRequest $request, KnowledgeDocument $document): KnowledgeDocumentResource
    {
        Gate::authorize('update', $document);
        abort_unless($document->status->isEditable(), 409, 'Only a draft can be edited. Archive this document and add a new version.');

        $document->update([...$this->attributes($request), 'created_by' => $request->user()->id]);
        $this->audit->record($request->user(), 'knowledge.updated', $document);

        return $this->resource($document);
    }

    public function destroy(Request $request, KnowledgeDocument $document): Response
    {
        Gate::authorize('update', $document);
        abort_unless($document->status === KnowledgeStatus::Draft, 409, 'Only a draft can be deleted. Archive the document instead.');

        $this->audit->record($request->user(), 'knowledge.deleted', $document);
        $document->delete();

        return response()->noContent();
    }

    /**
     * @return array<string, mixed>
     */
    private function attributes(KnowledgeDocumentRequest $request): array
    {
        $file = $request->file('file');
        $content = $file === null ? (string) $request->validated('content') : (string) $file->get();

        if (! mb_check_encoding($content, 'UTF-8') || mb_strlen(trim($content)) < 40) {
            throw ValidationException::withMessages(['content' => 'Provide at least 40 characters of UTF-8 text.']);
        }

        return [
            ...$request->safe()->only(['title', 'source_url', 'source_version']),
            'content' => trim($content),
        ];
    }

    private function resource(KnowledgeDocument $document): KnowledgeDocumentResource
    {
        return new KnowledgeDocumentResource($document->load(['creator', 'reviewer'])->loadCount('chunks'));
    }
}
