<?php

namespace App\Services\Clinical;

use App\Enums\TruthValue;

/**
 * @phpstan-type Evidence array{field: string, operator: string, value: mixed, actual: string|int|float|null}
 */
final readonly class ConditionResult
{
    /**
     * @param  list<Evidence>  $supporting
     * @param  list<Evidence>  $contradicting
     * @param  list<Evidence>  $missing
     */
    public function __construct(
        public TruthValue $truth,
        public array $supporting = [],
        public array $contradicting = [],
        public array $missing = [],
    ) {}

    /**
     * @return array{supporting: list<Evidence>, contradicting: list<Evidence>, missing: list<Evidence>}
     */
    public function evidence(): array
    {
        return [
            'supporting' => $this->supporting,
            'contradicting' => $this->contradicting,
            'missing' => $this->missing,
        ];
    }
}
