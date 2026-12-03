<?php

namespace Tests\Unit\Services\AI;

use App\Services\AI\KnowledgeChunker;
use Tests\TestCase;

class KnowledgeChunkerTest extends TestCase
{
    public function test_headings_start_a_new_section(): void
    {
        $chunks = (new KnowledgeChunker)->chunk("Introduction text.\n\n## Testing\n\nTest first.\n\n## Referral\nRefer early.");

        $this->assertSame([
            ['section' => null, 'content' => 'Introduction text.'],
            ['section' => 'Testing', 'content' => 'Test first.'],
            ['section' => 'Referral', 'content' => 'Refer early.'],
        ], $chunks);
    }

    public function test_short_paragraphs_are_joined_and_long_ones_are_split(): void
    {
        config(['clinical.knowledge.chunk_characters' => 100]);

        $joined = (new KnowledgeChunker)->chunk("One.\n\nTwo.");
        $split = (new KnowledgeChunker)->chunk(str_repeat('This sentence is repeated. ', 20));

        $this->assertCount(1, $joined);
        $this->assertGreaterThan(1, count($split));

        foreach ($split as $chunk) {
            $this->assertLessThanOrEqual(100, mb_strlen($chunk['content']));
        }
    }

    public function test_empty_text_gives_no_chunks(): void
    {
        $this->assertSame([], (new KnowledgeChunker)->chunk("  \n\n "));
    }
}
