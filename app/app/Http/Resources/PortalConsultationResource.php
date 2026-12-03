<?php

namespace App\Http\Resources;

use App\Models\Consultation;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Only what a clinician approved for release. Reasoning, AI output, rule results
 * and internal notes never appear here.
 *
 * @mixin Consultation
 */
class PortalConsultationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'date' => $this->created_at?->toIso8601String(),
            'facility' => $this->facility->name,
            'chief_complaint' => $this->chief_complaint,
            'diagnosis' => $this->currentDiagnosis?->diagnosis_text,
            'approved_advice' => $this->currentDiagnosis?->approved_advice,
            'referral' => $this->currentDiagnosis?->referral,
            'clinician' => $this->currentDiagnosis?->reviewer->name,
            'released_at' => $this->currentDiagnosis?->released_at?->toIso8601String(),
        ];
    }
}
