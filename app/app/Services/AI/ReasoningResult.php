<?php

namespace App\Services\AI;

use App\Models\KnowledgeChunk;
use Illuminate\Support\Collection;

final readonly class ReasoningResult
{
    /**
     * @param  array<string, mixed>  $output
     * @param  Collection<int, KnowledgeChunk>  $sources
     */
    public function __construct(
        public array $output,
        public AIResponse $response,
        public Collection $sources,
        public string $inputHash,
    ) {}
}
