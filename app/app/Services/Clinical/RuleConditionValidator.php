<?php

namespace App\Services\Clinical;

/**
 * Checks a condition tree supplied through the admin interface before it is
 * stored. Only known fields, operators and value types are accepted.
 */
class RuleConditionValidator
{
    private int $leafCount = 0;

    public function __construct(private readonly RuleFieldCatalogue $catalogue) {}

    /**
     * @param  array<array-key, mixed>  $conditions
     * @return list<string> Error messages, empty when the tree is valid.
     */
    public function errors(array $conditions): array
    {
        $this->leafCount = 0;
        $errors = [];

        if (! $this->isGroup($conditions)) {
            return ['Conditions must start with an ALL or ANY group.'];
        }

        $this->walk($conditions, 1, $this->catalogue->all(), $errors);

        if ($this->leafCount > (int) config('clinical.rules.max_conditions')) {
            $errors[] = 'A rule may contain at most '.config('clinical.rules.max_conditions').' conditions.';
        }

        return array_values(array_unique($errors));
    }

    /**
     * @param  array<array-key, mixed>  $node
     * @param  array<string, array{field: string, label: string, group: string, type: string, options: list<string>}>  $fields
     * @param  list<string>  $errors
     */
    private function walk(array $node, int $depth, array $fields, array &$errors): void
    {
        if ($depth > (int) config('clinical.rules.max_depth')) {
            $errors[] = 'Conditions are nested too deeply.';

            return;
        }

        if (! $this->isGroup($node)) {
            $this->leafCount++;
            $this->checkLeaf($node, $fields, $errors);

            return;
        }

        $children = $node['all'] ?? $node['any'];

        if (! is_array($children) || $children === [] || ! array_is_list($children)) {
            $errors[] = 'Every group needs at least one condition.';

            return;
        }

        foreach ($children as $child) {
            if (! is_array($child)) {
                $errors[] = 'Every condition must be an object.';

                continue;
            }

            $this->walk($child, $depth + 1, $fields, $errors);
        }
    }

    /**
     * @param  array<array-key, mixed>  $leaf
     * @param  array<string, array{field: string, label: string, group: string, type: string, options: list<string>}>  $fields
     * @param  list<string>  $errors
     */
    private function checkLeaf(array $leaf, array $fields, array &$errors): void
    {
        if (array_diff(array_keys($leaf), ['field', 'operator', 'value']) !== []) {
            $errors[] = 'A condition may only contain a field, an operator and a value.';

            return;
        }

        $fieldName = $leaf['field'] ?? null;
        $operator = $leaf['operator'] ?? null;
        $field = is_string($fieldName) ? ($fields[$fieldName] ?? null) : null;

        if ($field === null) {
            $errors[] = 'Unknown field: '.(is_string($fieldName) ? mb_substr($fieldName, 0, 80) : 'not set').'.';

            return;
        }

        if (! is_string($operator) || ! in_array($operator, ConditionEvaluator::OPERATORS, true)) {
            $errors[] = "Choose a supported comparison for {$field['label']}.";

            return;
        }

        if (! $this->valueIsValid($field, $operator, $leaf['value'] ?? null)) {
            $errors[] = "The value for {$field['label']} does not suit the chosen comparison.";
        }
    }

    /**
     * @param  array{field: string, label: string, group: string, type: string, options: list<string>}  $field
     */
    private function valueIsValid(array $field, string $operator, mixed $value): bool
    {
        $isNumber = $field['type'] === 'number';

        $accepts = fn (mixed $single): bool => match ($field['type']) {
            'number' => is_int($single) || is_float($single),
            'choice' => is_string($single) && in_array($single, $field['options'], true),
            default => is_string($single) && trim($single) !== '' && mb_strlen($single) <= 100,
        };

        return match ($operator) {
            'known', 'missing' => $value === null,
            'eq', 'neq' => $accepts($value),
            'in' => is_array($value) && $value !== [] && count($value) <= 20
                && collect($value)->every(fn (mixed $single): bool => $accepts($single)),
            'between' => $isNumber && is_array($value) && array_is_list($value) && count($value) === 2
                && $accepts($value[0]) && $accepts($value[1]) && $value[0] <= $value[1],
            default => $isNumber && $accepts($value),
        };
    }

    /**
     * @param  array<array-key, mixed>  $node
     */
    private function isGroup(array $node): bool
    {
        return count($node) === 1 && (array_key_exists('all', $node) || array_key_exists('any', $node));
    }
}
