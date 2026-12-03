<?php

namespace Database\Factories;

use App\Enums\FindingPresence;
use App\Models\Consultation;
use App\Models\ConsultationSymptom;
use App\Models\Symptom;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ConsultationSymptom>
 */
class ConsultationSymptomFactory extends Factory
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
            'symptom_id' => Symptom::factory(),
            'presence' => FindingPresence::Present,
        ];
    }
}
