<?php

namespace App\Http\Resources;

use App\Enums\RuleStatus;
use App\Models\DiagnosisRule;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Gate;

/**
 * @mixin DiagnosisRule
 */
class RuleResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'rule_key' => $this->rule_key,
            'version' => $this->version,
            'category' => $this->category->value,
            'name' => $this->name,
            'disease_id' => $this->disease_id,
            'disease' => $this->whenLoaded('disease', fn (): ?string => $this->disease?->name),
            'conditions' => $this->conditions,
            'output' => $this->output,
            'priority' => $this->priority,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'editable' => $this->status->isEditable(),
            'source_reference' => $this->source_reference,
            'created_by' => $this->whenLoaded('creator', fn (): ?string => $this->creator?->name),
            'reviewed_by' => $this->whenLoaded('reviewer', fn (): ?string => $this->reviewer?->name),
            'reviewed_at' => $this->reviewed_at?->toIso8601String(),
            'review_notes' => $this->review_notes,
            'can_review' => $this->status === RuleStatus::InReview && Gate::allows('review', $this->resource),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
