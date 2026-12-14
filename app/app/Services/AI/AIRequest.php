<?php

namespace App\Services\AI;

final readonly class AIRequest
{
    /**
     * @param  list<array{role: string, content: string}>  $input
     * @param  array<string, mixed>  $schema
     */
    public function __construct(
        public string $instructions,
        public array $input,
        public string $schemaName,
        public array $schema,
        public ?string $safetyIdentifier = null,
        // Overrides the configured limit, for answers that may be long.
        public ?int $maxOutputTokens = null,
    ) {}

    /**
     * Fingerprint for reproducibility. It lets two requests be compared without
     * keeping the prompt itself.
     */
    public function hash(): string
    {
        return hash('sha256', (string) json_encode([$this->instructions, $this->input, $this->schema]));
    }
}
