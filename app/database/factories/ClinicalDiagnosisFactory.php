<?php

namespace Database\Factories;

use App\Enums\ReviewDecision;
use App\Models\ClinicalDiagnosis;
use App\Models\Consultation;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ClinicalDiagnosis>
 */
class ClinicalDiagnosisFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'consultation_id' => Consultation::factory()->completed(),
            'diagnosis_text' => 'Uncomplicated malaria, test confirmed',
            'review_decision' => ReviewDecision::Manual,
            'approved_advice' => 'Rest, drink fluids and return if you feel worse.',
            'reviewed_by' => User::factory()->clinician(),
            'reviewed_at' => now(),
        ];
    }

    public function released(): static
    {
        return $this->state(fn (array $attributes): array => ['released_at' => now()]);
    }
}
