<?php

namespace App\Services\AI;

use App\Enums\ReplyScope;

/**
 * Checks chat text one sentence at a time, so the same rules apply while a reply
 * is streamed and when it is stored. Withheld text is dropped, never reworded.
 */
class ReplyGuard
{
    /**
     * A line of a list counts as a sentence. Each one keeps its leading space, so
     * joining them restores the text.
     *
     * @return list<string>
     */
    public function sentences(string $text): array
    {
        return preg_split('/(?<!\n)(?=\n)|(?<=[.!?])(?=\s)|(?<=[.!?]["\'”’)\]])(?=\s)/u', $text, -1, PREG_SPLIT_NO_EMPTY) ?: [];
    }

    public function namesDose(string $text): bool
    {
        return $this->matches('dosing', $text);
    }

    public function allows(string $sentence): bool
    {
        return ! $this->namesDose($sentence) && ! $this->matches('provider', $sentence);
    }

    /**
     * @return array{text: string, withheld: int}
     */
    public function clean(string $reply, ReplyScope $scope): array
    {
        $sentences = $this->sentences(trim($reply));
        $kept = array_values(array_filter($sentences, $this->allows(...)));
        $withheld = count($sentences) - count($kept);

        return [
            'text' => trim(implode('', array_slice($kept, 0, $this->maxSentences($scope)))),
            'withheld' => $withheld,
        ];
    }

    /**
     * A refusal stays short, so it cannot carry the content it declines to give.
     */
    public function maxSentences(?ReplyScope $scope): ?int
    {
        return $scope === ReplyScope::OutOfScope ? (int) config('assistant.reply.max_out_of_scope_sentences') : null;
    }

    private function matches(string $pattern, string $text): bool
    {
        return preg_match((string) config("assistant.withheld.{$pattern}"), $text) === 1;
    }
}
