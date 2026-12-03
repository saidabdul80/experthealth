<?php

namespace App\Services\Clinical;

use App\Enums\TruthValue;
use InvalidArgumentException;

/**
 * Evaluates nested ALL/ANY condition trees with three-valued logic. Conditions
 * are plain data: nothing supplied by an administrator is ever executed.
 */
class ConditionEvaluator
{
    public const array OPERATORS = ['eq', 'neq', 'in', 'gt', 'gte', 'lt', 'lte', 'between', 'known', 'missing'];

    /**
     * @param  array<string, mixed>  $node
     */
    public function evaluate(array $node, ClinicalFacts $facts): ConditionResult
    {
        if (isset($node['all']) && is_array($node['all'])) {
            return $this->evaluateGroup($node['all'], $facts, requireAll: true);
        }

        if (isset($node['any']) && is_array($node['any'])) {
            return $this->evaluateGroup($node['any'], $facts, requireAll: false);
        }

        return $this->evaluateLeaf($node, $facts);
    }

    /**
     * @param  array<array-key, mixed>  $children
     */
    private function evaluateGroup(array $children, ClinicalFacts $facts, bool $requireAll): ConditionResult
    {
        if ($children === []) {
            throw new InvalidArgumentException('A condition group cannot be empty.');
        }

        $results = array_map(
            fn (mixed $child): ConditionResult => is_array($child)
                ? $this->evaluate($child, $facts)
                : throw new InvalidArgumentException('Each condition must be an object.'),
            array_values($children),
        );

        $truths = array_map(fn (ConditionResult $result): TruthValue => $result->truth, $results);
        $decisive = $requireAll ? TruthValue::False : TruthValue::True;
        $otherwise = $requireAll ? TruthValue::True : TruthValue::False;

        $truth = match (true) {
            in_array($decisive, $truths, true) => $decisive,
            in_array(TruthValue::Unknown, $truths, true) => TruthValue::Unknown,
            default => $otherwise,
        };

        return new ConditionResult(
            $truth,
            array_merge(...array_map(fn (ConditionResult $result): array => $result->supporting, $results)),
            array_merge(...array_map(fn (ConditionResult $result): array => $result->contradicting, $results)),
            array_merge(...array_map(fn (ConditionResult $result): array => $result->missing, $results)),
        );
    }

    /**
     * @param  array<string, mixed>  $leaf
     */
    private function evaluateLeaf(array $leaf, ClinicalFacts $facts): ConditionResult
    {
        $field = $leaf['field'] ?? null;
        $operator = $leaf['operator'] ?? null;
        $expected = $leaf['value'] ?? null;

        if (! is_string($field) || ! is_string($operator) || ! in_array($operator, self::OPERATORS, true)) {
            throw new InvalidArgumentException('A condition needs a field and a supported operator.');
        }

        $actual = $facts->get($field);
        $evidence = [['field' => $field, 'operator' => $operator, 'value' => $expected, 'actual' => $actual]];

        if ($operator === 'known' || $operator === 'missing') {
            $holds = ($operator === 'known') === ($actual !== null);

            return $holds
                ? new ConditionResult(TruthValue::True, supporting: $evidence)
                : new ConditionResult(TruthValue::False, contradicting: $evidence);
        }

        if ($actual === null) {
            return new ConditionResult(TruthValue::Unknown, missing: $evidence);
        }

        $comparison = $this->compare($operator, $actual, $expected);

        return match ($comparison) {
            true => new ConditionResult(TruthValue::True, supporting: $evidence),
            false => new ConditionResult(TruthValue::False, contradicting: $evidence),
            null => new ConditionResult(TruthValue::Unknown, missing: $evidence),
        };
    }

    /**
     * Returns null when the two values cannot be meaningfully compared.
     */
    private function compare(string $operator, string|int|float $actual, mixed $expected): ?bool
    {
        return match ($operator) {
            'eq' => $this->same($actual, $expected),
            'neq' => ! $this->same($actual, $expected),
            'in' => is_array($expected)
                ? collect($expected)->contains(fn (mixed $option): bool => $this->same($actual, $option))
                : null,
            'between' => is_array($expected) && count($expected) === 2
                && is_numeric($actual) && is_numeric($expected[0] ?? null) && is_numeric($expected[1] ?? null)
                    ? (float) $actual >= (float) $expected[0] && (float) $actual <= (float) $expected[1]
                    : null,
            default => is_numeric($actual) && is_numeric($expected)
                ? match ($operator) {
                    'gt' => (float) $actual > (float) $expected,
                    'gte' => (float) $actual >= (float) $expected,
                    'lt' => (float) $actual < (float) $expected,
                    'lte' => (float) $actual <= (float) $expected,
                    default => null,
                }
            : null,
        };
    }

    private function same(string|int|float $actual, mixed $expected): bool
    {
        if (is_numeric($actual) && is_numeric($expected)) {
            return (float) $actual === (float) $expected;
        }

        return is_scalar($expected) && mb_strtolower((string) $actual) === mb_strtolower(trim((string) $expected));
    }
}
