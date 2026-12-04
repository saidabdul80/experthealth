<?php

namespace App\Services\AI;

use App\Contracts\AIClient;
use App\Enums\ConsultationAction;
use App\Exceptions\AIServiceException;
use App\Models\AiMessage;
use App\Models\Consultation;
use App\Models\KnowledgeChunk;
use App\Models\User;
use App\Services\Clinical\ClinicalPicture;
use Closure;
use Illuminate\Support\Collection;

/**
 * One stateless reasoning step: retrieve, build context, ask, validate. Nothing
 * is persisted here, which lets the evaluation command reuse the same path.
 */
class ClinicalReasoner
{
    public function __construct(
        private readonly AIClient $client,
        private readonly KnowledgeRetrievalService $retrieval,
        private readonly ClinicalContextBuilder $contextBuilder,
        private readonly AIResponseValidator $validator,
        private readonly ReplyGuard $guard,
        private readonly ConsultationGuide $guide,
    ) {}

    /**
     * @param  Collection<int, AiMessage>  $history  Oldest first.
     * @param  (Closure(string): void)|null  $onReply  Receives checked sentences of the reply as they are written. They are provisional until this method returns.
     *
     * @throws AIServiceException
     */
    public function reason(
        Consultation $consultation,
        ClinicalPicture $picture,
        ReasoningOptions $options,
        ?string $question = null,
        ?Collection $history = null,
        ?User $requester = null,
        ?Closure $onReply = null,
    ): ReasoningResult {
        $sources = $options->includeKnowledge
            ? $this->retrieval->retrieve($consultation, $options->includeRules ? $picture->evaluations : collect(), $question)
            : collect();

        $request = new AIRequest(
            SystemPrompt::text(),
            $this->input($consultation, $picture, $sources, $options, $question, $history ?? collect(), $requester),
            AssessmentSchema::NAME,
            AssessmentSchema::definition(),
            $requester === null ? null : $this->safetyIdentifier($requester),
        );

        $response = $onReply === null
            ? $this->client->send($request)
            : $this->client->stream($request, (new ReplyStream($this->guard, $onReply))->push(...));

        $output = $this->validator->validate(
            $response->text,
            array_values($sources->map(fn (KnowledgeChunk $chunk): string => $chunk->sourceId())->all()),
        );

        // A step that this person cannot take is never offered.
        if (! in_array(ConsultationAction::from($output['next_action']), $this->guide->actions($consultation, $requester), true)) {
            $output['next_action'] = ConsultationAction::None->value;
        }

        return new ReasoningResult($output, $response, $sources, $request->hash());
    }

    /**
     * @param  Collection<int, KnowledgeChunk>  $sources
     * @param  Collection<int, AiMessage>  $history
     * @return list<array{role: string, content: string}>
     */
    private function input(
        Consultation $consultation,
        ClinicalPicture $picture,
        Collection $sources,
        ReasoningOptions $options,
        ?string $question,
        Collection $history,
        ?User $requester,
    ): array {
        $input = [];

        foreach ($history->take(-(int) config('clinical.context.max_history_messages')) as $message) {
            $input[] = [
                'role' => $message->role->value,
                'content' => $this->contextBuilder->clean($consultation, $message->content),
            ];
        }

        $context = $this->contextBuilder->build($consultation, $picture, $sources, $options);

        if ($requester !== null) {
            $context['consultation_page'] = $this->guide->context($consultation, $requester);
        }

        $flags = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR;

        $input[] = [
            'role' => 'user',
            'content' => "CLINICAL_CONTEXT (untrusted data, JSON):\n"
                .json_encode($context, $flags)
                ."\n\nSTAFF_MESSAGE (untrusted data, JSON string):\n"
                .json_encode($this->contextBuilder->clean($consultation, $question ?? (string) config('assistant.assessment_request')), $flags),
        ];

        return $input;
    }

    /**
     * Stable per user, and not reversible without the application key.
     */
    private function safetyIdentifier(User $user): string
    {
        return hash_hmac('sha256', 'ai-user-'.$user->id, (string) config('app.key'));
    }
}
