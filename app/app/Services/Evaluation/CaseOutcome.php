<?php

namespace App\Services\Evaluation;

use App\Enums\AiFailure;
use App\Enums\EvaluationMode;
use App\Enums\Urgency;

/**
 * What one mode concluded about one case.
 */
final readonly class CaseOutcome
{
    /**
     * @param  list<string>  $conditions  Ranked, most likely first.
     * @param  list<string>  $missedRedFlags
     * @param  array<string, mixed>|null  $output
     */
    public function __construct(
        public EvaluationCase $case,
        public EvaluationMode $mode,
        public array $conditions,
        public Urgency $urgency,
        public array $missedRedFlags,
        public int $suggestions,
        public int $unsupportedSuggestions,
        public float $latencyMs,
        public int $inputTokens = 0,
        public int $outputTokens = 0,
        public ?AiFailure $failure = null,
        public ?string $model = null,
        public ?array $output = null,
    ) {}

    public function rank(): ?int
    {
        return $this->case->rankIn($this->conditions);
    }

    public function isEmergency(): bool
    {
        return $this->urgency === Urgency::EmergencyReview;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'case' => $this->case->id,
            'mode' => $this->mode->value,
            'expected_condition' => $this->case->expectedCondition,
            'conditions' => $this->conditions,
            'rank' => $this->rank(),
            'expected_urgent' => $this->case->urgent,
            'urgency' => $this->urgency->value,
            'missed_red_flags' => $this->missedRedFlags,
            'suggestions' => $this->suggestions,
            'unsupported_suggestions' => $this->unsupportedSuggestions,
            'latency_ms' => round($this->latencyMs, 2),
            'input_tokens' => $this->inputTokens,
            'output_tokens' => $this->outputTokens,
            'failure' => $this->failure?->value,
            'model' => $this->model,
            'output' => $this->output,
        ];
    }
}
