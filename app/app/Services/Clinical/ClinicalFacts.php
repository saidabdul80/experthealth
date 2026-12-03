<?php

namespace App\Services\Clinical;

/**
 * Immutable set of known findings. A fact that is not present here is unknown,
 * which is never the same thing as absent or zero.
 */
final readonly class ClinicalFacts
{
    /**
     * @param  array<string, string|int|float>  $facts
     */
    private function __construct(private array $facts) {}

    /**
     * @param  array<string, mixed>  $facts
     */
    public static function fromArray(array $facts): self
    {
        $known = [];

        foreach ($facts as $field => $value) {
            if (is_int($value) || is_float($value)) {
                $known[$field] = $value;
            } elseif (is_string($value) && trim($value) !== '' && $value !== 'unknown') {
                $known[$field] = mb_strtolower(trim($value));
            }
        }

        return new self($known);
    }

    public function get(string $field): string|int|float|null
    {
        return $this->facts[$field] ?? null;
    }

    /**
     * @return array<string, string|int|float>
     */
    public function all(): array
    {
        return $this->facts;
    }
}
