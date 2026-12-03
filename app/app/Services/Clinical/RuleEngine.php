<?php

namespace App\Services\Clinical;

use App\Enums\RuleCategory;
use App\Enums\RuleOutcome;
use App\Enums\RuleStatus;
use App\Enums\TruthValue;
use App\Models\DiagnosisRule;
use Illuminate\Support\Collection;

/**
 * Evaluates every live rule independently, so several conditions can match the
 * same patient. Rules never confirm a diagnosis.
 */
class RuleEngine
{
    public function __construct(private readonly ConditionEvaluator $evaluator) {}

    /**
     * Matched rules and rules that could match once missing findings are known.
     *
     * @return Collection<int, RuleEvaluation>
     */
    public function evaluate(ClinicalFacts $facts, RuleCategory $category = RuleCategory::Diagnostic): Collection
    {
        return $this->liveRules($category)
            ->map(fn (DiagnosisRule $rule): RuleEvaluation => $this->evaluateRule($rule, $facts))
            ->reject(fn (RuleEvaluation $evaluation): bool => $evaluation->outcome === RuleOutcome::NotMatched)
            ->sortBy([
                fn (RuleEvaluation $a, RuleEvaluation $b): int => (int) $b->matched() <=> (int) $a->matched(),
                fn (RuleEvaluation $a, RuleEvaluation $b): int => $a->rule->priority <=> $b->rule->priority,
                fn (RuleEvaluation $a, RuleEvaluation $b): int => $a->rule->id <=> $b->rule->id,
            ])
            ->values();
    }

    public function evaluateRule(DiagnosisRule $rule, ClinicalFacts $facts): RuleEvaluation
    {
        $result = $this->evaluator->evaluate($rule->conditions, $facts);

        return new RuleEvaluation($rule, $this->outcome($result), $result);
    }

    /**
     * An unknown result is only worth showing when some evidence supports it.
     */
    private function outcome(ConditionResult $result): RuleOutcome
    {
        return match (true) {
            $result->truth === TruthValue::True => RuleOutcome::Matched,
            $result->truth === TruthValue::Unknown && $result->supporting !== [] => RuleOutcome::Possible,
            default => RuleOutcome::NotMatched,
        };
    }

    /**
     * @return Collection<int, DiagnosisRule>
     */
    private function liveRules(RuleCategory $category): Collection
    {
        $statuses = config('clinical.demo_rules_enabled')
            ? [RuleStatus::Active, RuleStatus::Demo]
            : [RuleStatus::Active];

        return DiagnosisRule::query()
            ->with('disease')
            ->where('category', $category)
            ->whereIn('status', $statuses)
            ->orderBy('priority')
            ->orderBy('id')
            ->get()
            ->toBase();
    }
}
