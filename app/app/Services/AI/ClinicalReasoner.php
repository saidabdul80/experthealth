<?php

namespace App\Services\AI;

use App\Contracts\AIClient;
use App\Exceptions\AIServiceException;
use App\Models\AiMessage;
use App\Models\Consultation;
use App\Models\KnowledgeChunk;
use App\Models\User;
use App\Services\Clinical\ClinicalPicture;
use Illuminate\Support\Collection;

/**
 * One stateless reasoning step: retrieve, build context, ask, validate. Nothing
 * is persisted here, which lets the evaluation command reuse the same path.
 */
class ClinicalReasoner
{
    private const string DEFAULT_REQUEST = 'Reassess this patient using the current findings.';

    public function __construct(
        private readonly AIClient $client,
        private readonly KnowledgeRetrievalService $retrieval,
        private readonly ClinicalContextBuilder $contextBuilder,
        private readonly AIResponseValidator $validator,
    ) {}

    /**
     * @param  Collection<int, AiMessage>  $history  Oldest first.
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
    ): ReasoningResult {
        $sources = $options->includeKnowledge
            ? $this->retrieval->retrieve($consultation, $options->includeRules ? $picture->evaluations : collect(), $question)
            : collect();

        $request = new AIRequest(
            SystemPrompt::text(),
            $this->input($consultation, $picture, $sources, $options, $question, $history ?? collect()),
            AssessmentSchema::NAME,
            AssessmentSchema::definition(),
            $requester === null ? null : $this->safetyIdentifier($requester),
        );

        $response = $this->client->send($request);

        $output = $this->validator->validate(
            $response->text,
            array_values($sources->map(fn (KnowledgeChunk $chunk): string => $chunk->sourceId())->all()),
        );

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
    ): array {
        $input = [];

        foreach ($history->take(-(int) config('clinical.context.max_history_messages')) as $message) {
            $input[] = [
                'role' => $message->role->value,
                'content' => $this->contextBuilder->clean($consultation, $message->content),
            ];
        }

        $context = $this->contextBuilder->build($consultation, $picture, $sources, $options);
        $flags = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR;

        $input[] = [
            'role' => 'user',
            'content' => "CLINICAL_CONTEXT (untrusted data, JSON):\n"
                .json_encode($context, $flags)
                ."\n\nSTAFF_MESSAGE (untrusted data, JSON string):\n"
                .json_encode($this->contextBuilder->clean($consultation, $question ?? self::DEFAULT_REQUEST), $flags),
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
