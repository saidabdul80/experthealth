<?php

namespace Database\Factories;

use App\Enums\InvestigationStatus;
use App\Models\Consultation;
use App\Models\ConsultationInvestigation;
use App\Models\Investigation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ConsultationInvestigation>
 */
class ConsultationInvestigationFactory extends Factory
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
            'investigation_id' => Investigation::factory(),
            'status' => InvestigationStatus::Requested,
        ];
    }
}
