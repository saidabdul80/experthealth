<?php

namespace Database\Factories;

use App\Enums\ConsultationStatus;
use App\Models\Consultation;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Consultation>
 */
class ConsultationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'patient_id' => Patient::factory(),
            'facility_id' => fn (array $attributes) => Patient::query()->whereKey($attributes['patient_id'])->value('facility_id'),
            'staff_id' => fn (array $attributes) => User::factory()->create(['facility_id' => $attributes['facility_id']])->id,
            'chief_complaint' => 'Fever and headache',
            'history' => null,
            'examination_notes' => null,
            'status' => ConsultationStatus::InProgress,
        ];
    }

    public function completed(): static
    {
        return $this->state(fn (array $attributes): array => ['status' => ConsultationStatus::Completed, 'completed_at' => now()]);
    }
}
