<?php

namespace Database\Factories;

use App\Models\Consultation;
use App\Models\VitalSign;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<VitalSign>
 */
class VitalSignFactory extends Factory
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
            'temperature_c' => 37.0,
            'systolic_bp' => 120,
            'diastolic_bp' => 78,
            'pulse' => 78,
            'respiratory_rate' => 16,
            'spo2' => 98,
            'recorded_at' => now(),
        ];
    }
}
