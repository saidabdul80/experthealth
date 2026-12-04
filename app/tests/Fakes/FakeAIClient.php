<?php

namespace Tests\Fakes;

use App\Contracts\AIClient;
use App\Enums\AiFailure;
use App\Exceptions\AIServiceException;
use App\Services\AI\AIRequest;
use App\Services\AI\AIResponse;
use Closure;

/**
 * Test fixture. It returns scripted output and records what would have left the
 * application.
 */
class FakeAIClient implements AIClient
{
    /** @var list<AIRequest> */
    public array $requests = [];

    /** @var list<string|AiFailure> */
    private array $script = [];

    /**
     * @param  array<string, mixed>  $overrides
     */
    public function willReturn(array $overrides = []): self
    {
        return $this->willReturnRaw((string) json_encode([...self::output(), ...$overrides]));
    }

    public function willReturnRaw(string $text): self
    {
        $this->script[] = $text;

        return $this;
    }

    public function willFail(AiFailure $failure): self
    {
        $this->script[] = $failure;

        return $this;
    }

    public function send(AIRequest $request): AIResponse
    {
        $this->requests[] = $request;
        $next = array_shift($this->script) ?? (string) json_encode(self::output());

        if ($next instanceof AiFailure) {
            throw new AIServiceException($next);
        }

        return new AIResponse($next, 'fake-model', 100, 50, 12);
    }

    public function stream(AIRequest $request, Closure $onDelta): AIResponse
    {
        $response = $this->send($request);

        foreach (mb_str_split($response->text, 7) as $delta) {
            $onDelta($delta);
        }

        return $response;
    }

    public function sentText(): string
    {
        return implode("\n", array_map(
            fn (AIRequest $request): string => $request->instructions."\n".json_encode($request->input, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            $this->requests,
        ));
    }

    /**
     * @return array<string, mixed>
     */
    public static function output(): array
    {
        return [
            'scope' => 'clinical',
            'reply' => 'Malaria is worth testing for. How long has the fever been present?',
            'next_action' => 'none',
            'assessment_status' => 'needs_information',
            'summary' => 'Febrile illness. More information is needed.',
            'urgency' => 'routine_review',
            'red_flags' => [],
            'follow_up_questions' => ['How long has the fever been present?'],
            'differential_diagnoses' => [[
                'condition' => 'Malaria',
                'reasoning' => 'Fever is compatible.',
                'supporting_findings' => ['Fever'],
                'contradictory_findings' => [],
                'missing_evidence' => ['Malaria test result'],
                'source_ids' => [],
            ]],
            'recommended_investigations' => [['name' => 'Malaria rapid test', 'rationale' => 'Needed to support or exclude malaria.']],
            'management_considerations' => [],
            'referral_advice' => null,
            'limitations' => ['Symptoms alone cannot confirm the diagnosis.'],
            'source_ids' => [],
        ];
    }
}
