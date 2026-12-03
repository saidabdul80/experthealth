<?php

namespace Database\Factories;

use App\Enums\AiAssessmentState;
use App\Enums\Urgency;
use App\Models\AiAssessment;
use App\Models\Consultation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AiAssessment>
 */
class AiAssessmentFactory extends Factory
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
            'prompt_version' => 'test',
            'status' => AiAssessmentState::Completed,
            'urgency' => Urgency::Undetermined,
            'model' => 'test-model',
            'is_demo_fixture' => false,
        ];
    }

    public function failed(): static
    {
        return $this->state(fn (array $attributes): array => ['status' => AiAssessmentState::Failed, 'failure_code' => 'timeout']);
    }
}
