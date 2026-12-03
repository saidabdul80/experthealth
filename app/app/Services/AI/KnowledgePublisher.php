<?php

namespace App\Services\AI;

use App\Enums\KnowledgeStatus;
use App\Models\KnowledgeDocument;

/**
 * Splits a document into searchable passages. Only published documents are ever
 * retrieved, so this runs at publication.
 */
class KnowledgePublisher
{
    public function __construct(private readonly KnowledgeChunker $chunker) {}

    public function publish(KnowledgeDocument $document): void
    {
        $document->chunks()->delete();

        foreach ($this->chunker->chunk($document->content) as $position => $chunk) {
            $document->chunks()->create([...$chunk, 'position' => $position + 1]);
        }

        $document->update(['status' => KnowledgeStatus::Published]);
    }
}
