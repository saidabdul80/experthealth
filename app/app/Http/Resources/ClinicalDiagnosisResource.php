<?php

namespace App\Http\Resources;

use App\Models\ClinicalDiagnosis;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin ClinicalDiagnosis
 */
class ClinicalDiagnosisResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'disease_id' => $this->disease_id,
            'disease' => $this->disease?->name,
            'diagnosis_text' => $this->diagnosis_text,
            'ai_assessment_id' => $this->ai_assessment_id,
            'review_decision' => $this->review_decision->value,
            'review_decision_label' => $this->review_decision->label(),
            'reasoning' => $this->reasoning,
            'management_plan' => $this->management_plan,
            'referral' => $this->referral,
            'approved_advice' => $this->approved_advice,
            'reviewed_by' => $this->reviewer->name,
            'reviewed_at' => $this->reviewed_at->toIso8601String(),
            'released_at' => $this->released_at?->toIso8601String(),
            'amends_id' => $this->amends_id,
            'amendment_reason' => $this->amendment_reason,
        ];
    }
}
