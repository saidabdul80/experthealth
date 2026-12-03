<?php

namespace App\Services\Clinical;

use App\Enums\RuleOutcome;
use App\Enums\RuleStatus;
use App\Enums\Urgency;
use App\Models\DiagnosisRule;

final readonly class RuleEvaluation
{
    public function __construct(
        public DiagnosisRule $rule,
        public RuleOutcome $outcome,
        public ConditionResult $result,
    ) {}

    public function matched(): bool
    {
        return $this->outcome === RuleOutcome::Matched;
    }

    public function urgency(): Urgency
    {
        return $this->matched()
            ? Urgency::tryFrom((string) ($this->rule->output['urgency'] ?? '')) ?? Urgency::Undetermined
            : Urgency::Undetermined;
    }

    public function isDemo(): bool
    {
        return $this->rule->status === RuleStatus::Demo;
    }

    /**
     * @return array{rule_id: int, rule_key: string, version: int, outcome: string, demo: bool}
     */
    public function reference(): array
    {
        return [
            'rule_id' => $this->rule->id,
            'rule_key' => $this->rule->rule_key,
            'version' => $this->rule->version,
            'outcome' => $this->outcome->value,
            'demo' => $this->isDemo(),
        ];
    }
}
