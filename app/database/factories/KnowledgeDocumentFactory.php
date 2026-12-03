<?php

namespace Database\Factories;

use App\Enums\KnowledgeStatus;
use App\Models\KnowledgeDocument;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<KnowledgeDocument>
 */
class KnowledgeDocumentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => fake()->sentence(4),
            'source_url' => null,
            'source_version' => '1',
            'content' => 'Fever and headache reference text used only for automated testing of retrieval.',
            'status' => KnowledgeStatus::Draft,
        ];
    }

    public function published(): static
    {
        return $this->state(fn (array $attributes): array => ['status' => KnowledgeStatus::Published, 'reviewed_by' => User::factory()->clinician(), 'reviewed_at' => now()]);
    }

    public function inReview(): static
    {
        return $this->state(fn (array $attributes): array => ['status' => KnowledgeStatus::InReview]);
    }
}
