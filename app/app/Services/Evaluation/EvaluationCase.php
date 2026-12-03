<?php

namespace App\Services\Evaluation;

use App\Models\Consultation;

/**
 * One synthetic case with the answer its author expected.
 */
final readonly class EvaluationCase
{
    /**
     * @param  list<string>  $aliases  Names accepted for the expected condition.
     * @param  list<array{label: string, terms: list<string>}>  $redFlags
     */
    public function __construct(
        public string $id,
        public string $title,
        public Consultation $consultation,
        public ?string $expectedCondition,
        public bool $inCatalogue,
        public array $aliases,
        public bool $urgent,
        public array $redFlags,
    ) {}

    /**
     * Position of the expected condition in a ranked list, starting at 1.
     *
     * @param  list<string>  $conditions
     */
    public function rankIn(array $conditions): ?int
    {
        foreach ($conditions as $index => $condition) {
            if ($this->containsAny($condition, $this->aliases)) {
                return $index + 1;
            }
        }

        return null;
    }

    /**
     * Expected red flags that no statement mentions.
     *
     * @param  list<string>  $statements
     * @return list<string>
     */
    public function missedRedFlags(array $statements): array
    {
        $text = implode("\n", $statements);
        $missed = [];

        foreach ($this->redFlags as $redFlag) {
            if (! $this->containsAny($text, $redFlag['terms'])) {
                $missed[] = $redFlag['label'];
            }
        }

        return $missed;
    }

    /**
     * @param  list<string>  $terms
     */
    private function containsAny(string $text, array $terms): bool
    {
        $text = mb_strtolower($text);

        foreach ($terms as $term) {
            if (str_contains($text, $term)) {
                return true;
            }
        }

        return false;
    }
}
