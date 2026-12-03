<?php

namespace App\Http\Controllers\Api\Admin;

use App\Enums\KnowledgeStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\KnowledgeDocumentResource;
use App\Models\KnowledgeDocument;
use App\Models\User;
use App\Services\AI\KnowledgePublisher;
use App\Services\AuditLogger;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * draft -> in review -> approved -> published -> archived
 */
class KnowledgeWorkflowController extends Controller
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function submit(Request $request, KnowledgeDocument $document): KnowledgeDocumentResource
    {
        Gate::authorize('update', $document);

        return $this->transition($request->user(), $document, KnowledgeStatus::Draft, 'knowledge.submitted', fn (KnowledgeDocument $locked) => $locked->update([
            'status' => KnowledgeStatus::InReview,
            'review_notes' => null,
        ]));
    }

    public function review(Request $request, KnowledgeDocument $document): KnowledgeDocumentResource
    {
        Gate::authorize('review', $document);

        $data = $request->validate([
            'decision' => ['required', Rule::in(['approve', 'reject'])],
            'notes' => ['nullable', 'required_if:decision,reject', 'string', 'max:1000'],
        ]);
        $approved = $data['decision'] === 'approve';

        return $this->transition($request->user(), $document, KnowledgeStatus::InReview, $approved ? 'knowledge.approved' : 'knowledge.rejected', fn (KnowledgeDocument $locked) => $locked->update([
            'status' => $approved ? KnowledgeStatus::Approved : KnowledgeStatus::Draft,
            'review_notes' => $data['notes'] ?? null,
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]));
    }

    public function publish(Request $request, KnowledgeDocument $document, KnowledgePublisher $publisher): KnowledgeDocumentResource
    {
        Gate::authorize('update', $document);

        return $this->transition($request->user(), $document, KnowledgeStatus::Approved, 'knowledge.published', fn (KnowledgeDocument $locked) => $publisher->publish($locked));
    }

    public function archive(Request $request, KnowledgeDocument $document): KnowledgeDocumentResource
    {
        Gate::authorize('update', $document);

        return $this->transition($request->user(), $document, KnowledgeStatus::Published, 'knowledge.archived', fn (KnowledgeDocument $locked) => $locked->update([
            'status' => KnowledgeStatus::Archived,
        ]));
    }

    /**
     * @param  Closure(KnowledgeDocument): mixed  $change
     */
    private function transition(User $actor, KnowledgeDocument $document, KnowledgeStatus $from, string $action, Closure $change): KnowledgeDocumentResource
    {
        DB::transaction(function () use ($document, $from, $change): void {
            $locked = KnowledgeDocument::query()->lockForUpdate()->findOrFail($document->id);
            abort_unless($locked->status === $from, 409, "This is not possible while the document is {$locked->status->label()}.");
            $change($locked);
        });

        $document->refresh();
        $this->audit->record($actor, $action, $document);

        return new KnowledgeDocumentResource($document->load(['creator', 'reviewer'])->loadCount('chunks'));
    }
}
