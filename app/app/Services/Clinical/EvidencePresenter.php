<?php

namespace App\Services\Clinical;

/**
 * Turns rule evidence into short phrases that staff can read.
 */
class EvidencePresenter
{
    /** @var array<string, string>|null */
    private ?array $labels = null;

    public function __construct(private readonly RuleFieldCatalogue $catalogue) {}

    /**
     * @param  list<array{field: string, operator: string, value: mixed, actual: string|int|float|null}>  $evidence
     * @return list<string>
     */
    public function phrases(array $evidence): array
    {
        $phrases = array_map(
            fn (array $item): string => $this->phrase($item['field'], $item['actual']),
            $evidence,
        );

        return array_values(array_unique($phrases));
    }

    private function phrase(string $field, string|int|float|null $actual): string
    {
        $this->labels ??= $this->catalogue->labels();
        $label = $this->labels[$field] ?? $field;

        return $actual === null ? $label : "{$label}: {$actual}";
    }
}
