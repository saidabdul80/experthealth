<?php

namespace App\Services\Clinical;

use App\Enums\RuleCategory;
use App\Enums\TruthValue;
use App\Enums\Urgency;
use Illuminate\Support\Collection;

/**
 * Deterministic red-flag checks. These run before any AI request and nothing an
 * AI returns can remove or downgrade them.
 */
class ClinicalSafetyService
{
    public function __construct(
        private readonly ConditionEvaluator $evaluator,
        private readonly RuleEngine $ruleEngine,
    ) {}

    /**
     * @return Collection<int, SafetyAlert>
     */
    public function evaluate(ClinicalFacts $facts): Collection
    {
        $alerts = [...$this->builtInAlerts($facts), ...$this->ruleAlerts($facts)];

        return $this->withoutSuperseded(collect($alerts))
            ->sortByDesc(fn (SafetyAlert $alert): int => $alert->urgency->rank())
            ->values();
    }

    /**
     * @param  Collection<int, SafetyAlert>  $alerts
     */
    public function urgency(Collection $alerts): Urgency
    {
        return Urgency::highest(...$alerts->map(fn (SafetyAlert $alert): Urgency => $alert->urgency)->all());
    }

    /**
     * @return list<SafetyAlert>
     */
    private function builtInAlerts(ClinicalFacts $facts): array
    {
        $alerts = [];

        /** @var array{code: string, title: string, message: string, urgency: string, conditions: array<string, mixed>} $check */
        foreach (config('clinical.safety_checks', []) as $check) {
            $result = $this->evaluator->evaluate($check['conditions'], $facts);

            if ($result->truth === TruthValue::True) {
                $alerts[] = new SafetyAlert(
                    $check['code'],
                    $check['title'],
                    $check['message'],
                    Urgency::from($check['urgency']),
                    'built_in',
                    $result->supporting,
                );
            }
        }

        return $alerts;
    }

    /**
     * @return list<SafetyAlert>
     */
    private function ruleAlerts(ClinicalFacts $facts): array
    {
        $alerts = [];

        foreach ($this->ruleEngine->evaluate($facts, RuleCategory::Safety) as $evaluation) {
            if (! $evaluation->matched()) {
                continue;
            }

            $alerts[] = new SafetyAlert(
                $evaluation->rule->rule_key,
                $evaluation->rule->name,
                (string) ($evaluation->rule->output['summary'] ?? 'Review this finding promptly.'),
                Urgency::highest(Urgency::PromptReview, $evaluation->urgency()),
                $evaluation->isDemo() ? 'demo_rule' : 'rule',
                $evaluation->result->supporting,
            );
        }

        return $alerts;
    }

    /**
     * Severe chest pain already says everything the general chest pain alert does.
     *
     * @param  Collection<int, SafetyAlert>  $alerts
     * @return Collection<int, SafetyAlert>
     */
    private function withoutSuperseded(Collection $alerts): Collection
    {
        return $alerts->contains(fn (SafetyAlert $alert): bool => $alert->code === 'severe_chest_pain')
            ? $alerts->reject(fn (SafetyAlert $alert): bool => $alert->code === 'chest_pain')->values()
            : $alerts;
    }
}
