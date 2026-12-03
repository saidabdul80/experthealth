<?php

namespace App\Services\AI;

/**
 * Splits reference text into short passages, keeping the nearest heading.
 */
class KnowledgeChunker
{
    /**
     * @return list<array{section: string|null, content: string}>
     */
    public function chunk(string $content): array
    {
        $limit = max(100, (int) config('clinical.knowledge.chunk_characters'));
        $chunks = [];
        $section = null;
        $buffer = '';

        foreach (preg_split('/\R\s*\R/u', trim($content)) ?: [] as $block) {
            $block = trim($block);

            if (preg_match('/^#{1,6}\s+(.+?)(?:\R(.*))?$/us', $block, $matches) === 1) {
                $this->flush($chunks, $buffer, $section);
                $section = mb_substr(trim($matches[1]), 0, 255);
                $block = trim($matches[2] ?? '');
            }

            foreach ($this->split($block, $limit) as $piece) {
                if ($buffer !== '' && mb_strlen($buffer) + mb_strlen($piece) + 2 > $limit) {
                    $this->flush($chunks, $buffer, $section);
                }

                $buffer = $buffer === '' ? $piece : $buffer."\n\n".$piece;
            }
        }

        $this->flush($chunks, $buffer, $section);

        return $chunks;
    }

    /**
     * @param  list<array{section: string|null, content: string}>  $chunks
     */
    private function flush(array &$chunks, string &$buffer, ?string $section): void
    {
        if ($buffer !== '') {
            $chunks[] = ['section' => $section, 'content' => $buffer];
            $buffer = '';
        }
    }

    /**
     * @param  positive-int  $limit
     * @return list<string>
     */
    private function split(string $block, int $limit): array
    {
        if ($block === '') {
            return [];
        }

        if (mb_strlen($block) <= $limit) {
            return [$block];
        }

        $pieces = [];
        $current = '';

        foreach (preg_split('/(?<=[.!?])\s+/u', $block) ?: [] as $sentence) {
            foreach (mb_str_split($sentence, $limit) as $part) {
                if ($current !== '' && mb_strlen($current) + mb_strlen($part) + 1 > $limit) {
                    $pieces[] = $current;
                    $current = '';
                }

                $current = $current === '' ? $part : $current.' '.$part;
            }
        }

        if ($current !== '') {
            $pieces[] = $current;
        }

        return $pieces;
    }
}
