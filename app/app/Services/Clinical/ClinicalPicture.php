<?php

namespace App\Services\Clinical;

use App\Enums\Urgency;
use Illuminate\Support\Collection;

/**
 * Everything the deterministic services conclude about one consultation.
 */
final readonly class ClinicalPicture
{
    /**
     * @param  Collection<int, SafetyAlert>  $alerts
     * @param  Collection<int, RuleEvaluation>  $evaluations
     */
    public function __construct(
        public ClinicalFacts $facts,
        public Collection $alerts,
        public Collection $evaluations,
        public Urgency $urgency,
    ) {}
}
