<?php

namespace Database\Factories;

use App\Models\HealthFacility;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<HealthFacility>
 */
class HealthFacilityFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->company().' Clinic',
            'lga' => fake()->city(),
            'address' => fake()->streetAddress(),
            'active' => true,
        ];
    }
}
