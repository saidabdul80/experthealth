<?php

namespace Database\Factories;

use App\Enums\RuleCategory;
use App\Enums\RuleStatus;
use App\Models\DiagnosisRule;
use App\Models\Disease;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DiagnosisRule>
 */
class DiagnosisRuleFactory extends Factory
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
            'rule_key' => fake()->unique()->lexify('rule_????????'),
            'version' => 1,
            'category' => RuleCategory::Diagnostic,
            'name' => fake()->lexify('Name ??????'),
            'conditions' => ['all' => [['field' => 'vitals.temperature_c', 'operator' => 'gte', 'value' => 38]]],
            'output' => ['summary' => 'Consider testing.', 'urgency' => 'routine_review', 'suggested_investigations' => [], 'considerations' => []],
            'priority' => 100,
            'status' => RuleStatus::Draft,
        ];
    }

    public function active(): static
    {
        return $this->state(fn (array $attributes): array => ['status' => RuleStatus::Active, 'reviewed_by' => User::factory()->clinician(), 'reviewed_at' => now()]);
    }

    public function inReview(): static
    {
        return $this->state(fn (array $attributes): array => ['status' => RuleStatus::InReview]);
    }

    public function demo(): static
    {
        return $this->state(fn (array $attributes): array => ['status' => RuleStatus::Demo]);
    }

    public function safety(): static
    {
        return $this->state(fn (array $attributes): array => ['category' => RuleCategory::Safety, 'disease_id' => null]);
    }
}
