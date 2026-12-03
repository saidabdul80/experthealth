<?php

namespace App\Http\Resources;

use App\Enums\KnowledgeStatus;
use App\Models\KnowledgeDocument;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Gate;

/**
 * @mixin KnowledgeDocument
 */
class KnowledgeDocumentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'source_url' => $this->source_url,
            'source_version' => $this->source_version,
            'content' => $this->whenHas('content'),
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'editable' => $this->status->isEditable(),
            'chunks_count' => $this->whenCounted('chunks'),
            'created_by' => $this->whenLoaded('creator', fn (): ?string => $this->creator?->name),
            'reviewed_by' => $this->whenLoaded('reviewer', fn (): ?string => $this->reviewer?->name),
            'reviewed_at' => $this->reviewed_at?->toIso8601String(),
            'review_notes' => $this->review_notes,
            'can_review' => $this->status === KnowledgeStatus::InReview && Gate::allows('review', $this->resource),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
