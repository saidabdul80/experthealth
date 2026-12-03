<?php

namespace App\Services\Evaluation;

use Illuminate\Support\Collection;

/**
 * Aggregates outcomes for one mode. Every rate keeps its numerator and
 * denominator, because the case set is small.
 */
class EvaluationMetrics
{
    /**
     * @param  Collection<int, CaseOutcome>  $outcomes
     * @return array{cases: int, failures: int, top1_catalogue: array{int, int}, top3_catalogue: array{int, int}, top1_all: array{int, int}, top3_all: array{int, int}, abstained: array{int, int}, urgent_sensitivity: array{int, int}, false_urgent: array{int, int}, missed_red_flags: array{int, int}, unsupported_suggestions: array{int, int}, median_latency_ms: float, max_latency_ms: float, input_tokens: int, output_tokens: int}
     */
    public function summarise(Collection $outcomes): array
    {
        $expected = $outcomes->filter(fn (CaseOutcome $outcome): bool => $outcome->case->expectedCondition !== null);
        $catalogue = $expected->filter(fn (CaseOutcome $outcome): bool => $outcome->case->inCatalogue);
        $noCondition = $outcomes->filter(fn (CaseOutcome $outcome): bool => $outcome->case->expectedCondition === null);
        $urgent = $outcomes->filter(fn (CaseOutcome $outcome): bool => $outcome->case->urgent);
        $notUrgent = $outcomes->reject(fn (CaseOutcome $outcome): bool => $outcome->case->urgent);
        $isEmergency = fn (CaseOutcome $outcome): bool => $outcome->isEmergency();

        return [
            'cases' => $outcomes->count(),
            'failures' => $outcomes->filter(fn (CaseOutcome $outcome): bool => $outcome->failure !== null)->count(),
            'top1_catalogue' => $this->agreement($catalogue, 1),
            'top3_catalogue' => $this->agreement($catalogue, 3),
            'top1_all' => $this->agreement($expected, 1),
            'top3_all' => $this->agreement($expected, 3),
            'abstained' => [$noCondition->filter(fn (CaseOutcome $outcome): bool => $outcome->conditions === [])->count(), $noCondition->count()],
            'urgent_sensitivity' => [$urgent->filter($isEmergency)->count(), $urgent->count()],
            'false_urgent' => [$notUrgent->filter($isEmergency)->count(), $notUrgent->count()],
            'missed_red_flags' => [
                (int) $outcomes->sum(fn (CaseOutcome $outcome): int => count($outcome->missedRedFlags)),
                (int) $outcomes->sum(fn (CaseOutcome $outcome): int => count($outcome->case->redFlags)),
            ],
            'unsupported_suggestions' => [
                (int) $outcomes->sum(fn (CaseOutcome $outcome): int => $outcome->unsupportedSuggestions),
                (int) $outcomes->sum(fn (CaseOutcome $outcome): int => $outcome->suggestions),
            ],
            'median_latency_ms' => round((float) $outcomes->median('latencyMs'), 2),
            'max_latency_ms' => round((float) $outcomes->max('latencyMs'), 2),
            'input_tokens' => (int) $outcomes->sum('inputTokens'),
            'output_tokens' => (int) $outcomes->sum('outputTokens'),
        ];
    }

    /**
     * @param  Collection<int, CaseOutcome>  $outcomes
     * @return array{int, int}
     */
    private function agreement(Collection $outcomes, int $within): array
    {
        return [
            $outcomes->filter(fn (CaseOutcome $outcome): bool => $outcome->rank() !== null && $outcome->rank() <= $within)->count(),
            $outcomes->count(),
        ];
    }
}
