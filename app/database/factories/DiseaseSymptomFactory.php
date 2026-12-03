<?php

namespace Database\Factories;

use App\Models\Disease;
use App\Models\DiseaseSymptom;
use App\Models\Symptom;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DiseaseSymptom>
 */
class DiseaseSymptomFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'disease_id' => Disease::factory(),
            'symptom_id' => Symptom::factory(),
            'relationship' => 'supporting',
        ];
    }
}
