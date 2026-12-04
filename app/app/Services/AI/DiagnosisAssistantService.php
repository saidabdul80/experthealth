<?php

namespace App\Services\AI;

use App\Enums\AiAssessmentState;
use App\Enums\AiFailure;
use App\Enums\ConsultationStatus;
use App\Enums\MessageRole;
use App\Enums\ReplyScope;
use App\Enums\Urgency;
use App\Exceptions\AIServiceException;
use App\Exceptions\AssessmentConflictException;
use App\Models\AiAssessment;
use App\Models\AiConversation;
use App\Models\AiMessage;
use App\Models\Consultation;
use App\Models\KnowledgeChunk;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\Clinical\ClinicalPicture;
use App\Services\Clinical\ClinicalPictureService;
use App\Services\Clinical\RuleEvaluation;
use App\Services\Clinical\SafetyAlert;
use Closure;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Coordinates one assessment: deterministic checks first, then the AI step, then
 * persistence. A failed AI step still leaves the safety alerts and rule results.
 */
class DiagnosisAssistantService
{
    public function __construct(
        private readonly ClinicalPictureService $pictureService,
        private readonly ClinicalReasoner $reasoner,
        private readonly AuditLogger $audit,
    ) {}

    /**
     * Repeating a call with the same key returns the original assessment.
     *
     * @param  (Closure(string): void)|null  $onReply  Receives the reply while it is written. Discard it if the assessment fails.
     */
    public function assess(Consultation $consultation, User $user, string $idempotencyKey, ?string $question = null, ?Closure $onReply = null): AiAssessment
    {
        $requestHash = hash('sha256', (string) json_encode(['question' => $question]));
        $existing = $this->findExisting($consultation, $idempotencyKey, $requestHash);

        if ($existing !== null) {
            return $existing;
        }

        $lock = Cache::lock("consultation-assessment:{$consultation->id}", (int) config('assistant.stale_after_seconds'));

        if (! $lock->get()) {
            throw new AssessmentConflictException('An assessment is already running for this consultation.');
        }

        try {
            // Checked again under the lock: an identical request may have just finished.
            return $this->findExisting($consultation, $idempotencyKey, $requestHash)
                ?? $this->run($consultation, $user, $idempotencyKey, $requestHash, $question, $onReply);
        } finally {
            $lock->release();
        }
    }

    /**
     * @param  (Closure(string): void)|null  $onReply
     */
    private function run(Consultation $consultation, User $user, string $idempotencyKey, string $requestHash, ?string $question, ?Closure $onReply): AiAssessment
    {
        $picture = $this->pictureService->for($consultation);
        [$assessment, $conversation] = $this->open($consultation, $user, $picture, $idempotencyKey, $requestHash, $question);

        try {
            $this->ensureWithinTokenBudget($user);

            $result = $this->reasoner->reason(
                $consultation,
                $picture,
                ReasoningOptions::hybrid(),
                $question,
                $this->history($conversation, $assessment),
                $user,
                $onReply,
            );

            $this->complete($assessment, $conversation, $picture, $result);
        } catch (AIServiceException $exception) {
            $this->fail($assessment, $exception->failure);
        } catch (Throwable $exception) {
            $this->fail($assessment, AiFailure::Unexpected);
            Log::error('AI assessment failed unexpectedly', ['assessment_id' => $assessment->id, 'exception' => $exception::class]);
        }

        Log::info('AI assessment finished', [
            'assessment_id' => $assessment->id,
            'status' => $assessment->status->value,
            'failure_code' => $assessment->failure_code,
            'model' => $assessment->model,
            'latency_ms' => $assessment->latency_ms,
            'input_tokens' => $assessment->input_tokens,
            'output_tokens' => $assessment->output_tokens,
        ]);

        $this->audit->record($user, 'ai_assessment.requested', $assessment, [
            'consultation_id' => $consultation->id,
            'status' => $assessment->status->value,
            'failure_code' => $assessment->failure_code,
        ]);

        return $assessment;
    }

    /**
     * Saves the staff message and the deterministic results before the AI call,
     * so nothing is lost if that call fails.
     *
     * @return array{AiAssessment, AiConversation}
     */
    private function open(Consultation $consultation, User $user, ClinicalPicture $picture, string $idempotencyKey, string $requestHash, ?string $question): array
    {
        return DB::transaction(function () use ($consultation, $user, $picture, $idempotencyKey, $requestHash, $question): array {
            $conversation = AiConversation::firstOrCreate(
                ['consultation_id' => $consultation->id, 'status' => 'active'],
                ['created_by' => $user->id],
            );

            $assessment = AiAssessment::create([
                'consultation_id' => $consultation->id,
                'requested_by' => $user->id,
                'idempotency_key' => $idempotencyKey,
                'request_hash' => $requestHash,
                'prompt_version' => SystemPrompt::version(),
                'status' => AiAssessmentState::Pending,
                'urgency' => $picture->urgency,
                'safety_alerts' => $picture->alerts->map(fn (SafetyAlert $alert): array => $alert->toArray())->all(),
                'rule_references' => $picture->evaluations->map(fn (RuleEvaluation $evaluation): array => $evaluation->reference())->all(),
                'is_demo_fixture' => false,
            ]);

            foreach ($picture->evaluations as $evaluation) {
                $consultation->ruleMatches()->create([
                    'diagnosis_rule_id' => $evaluation->rule->id,
                    'assessment_id' => $assessment->id,
                    'evidence' => $evaluation->result->evidence(),
                    'outcome' => $evaluation->outcome,
                ]);
            }

            if ($question !== null) {
                $conversation->messages()->create([
                    'author_id' => $user->id,
                    'assessment_id' => $assessment->id,
                    'role' => MessageRole::User,
                    'content' => $question,
                ]);
            }

            if ($consultation->status === ConsultationStatus::Draft) {
                $consultation->update(['status' => ConsultationStatus::InProgress]);
            }

            return [$assessment, $conversation];
        });
    }

    private function complete(AiAssessment $assessment, AiConversation $conversation, ClinicalPicture $picture, ReasoningResult $result): void
    {
        $scope = ReplyScope::from((string) $result->output['scope']);
        $aiUrgency = $scope === ReplyScope::Clinical
            ? Urgency::from((string) $result->output['urgency'])
            : $this->lastClinicalUrgency($assessment);

        DB::transaction(function () use ($assessment, $conversation, $picture, $result, $scope, $aiUrgency): void {
            $assessment->update([
                'status' => AiAssessmentState::Completed,
                'model' => $result->response->model,
                'input_hash' => $result->inputHash,
                'structured_output' => $result->output,
                'scope' => $scope,
                'urgency' => Urgency::highest($picture->urgency, $aiUrgency),
                'context_references' => $result->sources
                    ->map(fn (KnowledgeChunk $chunk): array => [
                        'source_id' => $chunk->sourceId(),
                        'document_id' => $chunk->knowledge_document_id,
                        'title' => $chunk->document->title,
                        'section' => $chunk->section,
                        'source_version' => $chunk->document->source_version,
                        'source_url' => $chunk->document->source_url,
                        'excerpt' => $chunk->content,
                    ])
                    ->values()
                    ->all(),
                'input_tokens' => $result->response->inputTokens,
                'output_tokens' => $result->response->outputTokens,
                'latency_ms' => $result->response->latencyMs,
            ]);

            $conversation->messages()->create([
                'assessment_id' => $assessment->id,
                'role' => MessageRole::Assistant,
                'content' => $this->messageText($result->output),
            ]);
        });
    }

    /**
     * A greeting or an off-topic message must not lower the urgency in force.
     */
    private function lastClinicalUrgency(AiAssessment $current): Urgency
    {
        return AiAssessment::query()
            ->where('consultation_id', $current->consultation_id)
            ->where('id', '<', $current->id)
            ->where('status', AiAssessmentState::Completed)
            ->latest('id')
            ->first()
            ->urgency ?? Urgency::Undetermined;
    }

    private function fail(AiAssessment $assessment, AiFailure $failure): void
    {
        $assessment->update([
            'status' => AiAssessmentState::Failed,
            'failure_code' => $failure->value,
            'model' => config('openai.model'),
        ]);
    }

    private function findExisting(Consultation $consultation, string $idempotencyKey, string $requestHash): ?AiAssessment
    {
        $assessment = $consultation->assessments()->where('idempotency_key', $idempotencyKey)->first();

        if ($assessment === null) {
            return null;
        }

        if ($assessment->request_hash !== $requestHash) {
            throw new AssessmentConflictException('This request key was already used for a different message.');
        }

        if ($assessment->status === AiAssessmentState::Pending) {
            if ($assessment->created_at?->diffInSeconds(now()) < (int) config('assistant.stale_after_seconds')) {
                throw new AssessmentConflictException('This assessment is still running.');
            }

            $this->fail($assessment, AiFailure::Interrupted);
        }

        return $assessment;
    }

    /**
     * Earlier turns only: this request's own message is sent separately.
     *
     * @return Collection<int, AiMessage>
     */
    private function history(AiConversation $conversation, AiAssessment $current): Collection
    {
        return $conversation->messages()
            ->where('assessment_id', '!=', $current->id)
            ->whereRelation('assessment', 'status', AiAssessmentState::Completed)
            ->whereRelation('assessment', 'is_demo_fixture', false)
            ->latest('id')
            ->limit((int) config('clinical.context.max_history_messages'))
            ->get()
            ->reverse()
            ->values()
            ->toBase();
    }

    private function ensureWithinTokenBudget(User $user): void
    {
        $used = (int) AiAssessment::query()
            ->whereBelongsTo($user, 'requester')
            ->where('created_at', '>=', now()->startOfDay())
            ->sum('output_tokens');

        if ($used >= (int) config('openai.daily_output_tokens_per_user')) {
            throw new AIServiceException(AiFailure::TokenBudget);
        }
    }

    /**
     * Kept with the questions so that later turns know what was already asked.
     *
     * @param  array<string, mixed>  $output
     */
    private function messageText(array $output): string
    {
        $questions = array_map(fn (string $question): string => "- {$question}", $output['follow_up_questions']);

        return trim($output['reply'].($questions === [] ? '' : "\n\n".implode("\n", $questions)));
    }
}
