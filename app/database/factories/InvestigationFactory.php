<?php

namespace Database\Factories;

use App\Models\Investigation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Investigation>
 */
class InvestigationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => fake()->unique()->lexify('test_????????'),
            'name' => fake()->unique()->lexify('Name ??????'),
            'default_unit' => null,
            'default_reference_range' => null,
            'active' => true,
        ];
    }
}
