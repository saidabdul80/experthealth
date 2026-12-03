<?php

namespace Database\Factories;

use App\Enums\RuleOutcome;
use App\Models\Consultation;
use App\Models\DiagnosisRule;
use App\Models\RuleMatch;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RuleMatch>
 */
class RuleMatchFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'consultation_id' => Consultation::factory(),
            'diagnosis_rule_id' => DiagnosisRule::factory(),
            'evidence' => ['supporting' => [], 'contradicting' => [], 'missing' => []],
            'outcome' => RuleOutcome::Matched,
        ];
    }
}
