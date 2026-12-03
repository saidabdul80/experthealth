<?php

namespace App\Services\AI;

/**
 * Controls which local evidence the model sees. Normal use is always hybrid; the
 * other combination exists for the academic AI-only comparison.
 */
final readonly class ReasoningOptions
{
    public function __construct(
        public bool $includeRules = true,
        public bool $includeKnowledge = true,
    ) {}

    public static function hybrid(): self
    {
        return new self;
    }

    public static function aiOnly(): self
    {
        return new self(includeRules: false, includeKnowledge: false);
    }
}
