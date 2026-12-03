<?php

namespace App\Services\Clinical;

use App\Enums\Urgency;
use App\Models\Consultation;

class ClinicalPictureService
{
    public function __construct(
        private readonly ClinicalFactsBuilder $factsBuilder,
        private readonly ClinicalSafetyService $safetyService,
        private readonly RuleEngine $ruleEngine,
    ) {}

    public function for(Consultation $consultation): ClinicalPicture
    {
        $facts = $this->factsBuilder->fromConsultation($consultation);
        $alerts = $this->safetyService->evaluate($facts);
        $evaluations = $this->ruleEngine->evaluate($facts);

        return new ClinicalPicture($facts, $alerts, $evaluations, Urgency::highest(
            $this->safetyService->urgency($alerts),
            ...$evaluations->map(fn (RuleEvaluation $evaluation): Urgency => $evaluation->urgency())->all(),
        ));
    }
}
