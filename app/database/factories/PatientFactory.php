<?php

namespace Database\Factories;

use App\Enums\Sex;
use App\Models\HealthFacility;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Patient>
 */
class PatientFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'facility_id' => HealthFacility::factory(),
            'name' => fake()->name(),
            'date_of_birth' => now()->subYears(34)->subDays(10)->toDateString(),
            'sex' => Sex::Female,
            'phone' => '0803'.fake()->numerify('#######'),
            'address' => fake()->streetAddress(),
        ];
    }

    public function withPortalAccount(): static
    {
        return $this->state(fn (array $attributes): array => ['user_id' => User::factory()->patient()]);
    }
}
