<?php

namespace App\Http\Resources;

use App\Enums\AiFailure;
use App\Models\AiAssessment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin AiAssessment
 */
class AiAssessmentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'status' => $this->status->value,
            'failure_code' => $this->failure_code,
            'failure_message' => $this->failure_code === null ? null : (AiFailure::tryFrom($this->failure_code) ?? AiFailure::Unexpected)->message(),
            'urgency' => $this->urgency->value,
            'urgency_label' => $this->urgency->label(),
            'output' => $this->structured_output,
            'sources' => $this->context_references ?? [],
            'safety_alerts' => $this->safety_alerts ?? [],
            'is_demo_fixture' => $this->is_demo_fixture,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
