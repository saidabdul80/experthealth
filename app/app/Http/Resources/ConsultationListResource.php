<?php

namespace App\Http\Resources;

use App\Models\Consultation;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Consultation
 */
class ConsultationListResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'chief_complaint' => $this->chief_complaint,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'patient' => $this->whenLoaded('patient', fn (): array => [
                'id' => $this->patient->id,
                'name' => $this->patient->name,
                'patient_number' => $this->patient->patient_number,
                'age' => $this->patient->ageInYears(),
                'sex' => $this->patient->sex->value,
            ]),
            'staff' => $this->whenLoaded('staff', fn (): string => $this->staff->name),
            'urgency' => $this->whenLoaded('latestAssessment', fn (): ?string => $this->latestAssessment?->urgency->value),
            'diagnosis' => $this->whenLoaded('currentDiagnosis', fn (): ?string => $this->currentDiagnosis?->diagnosis_text),
            'released_at' => $this->whenLoaded('currentDiagnosis', fn (): ?string => $this->currentDiagnosis?->released_at?->toIso8601String()),
            'created_at' => $this->created_at?->toIso8601String(),
            'completed_at' => $this->completed_at?->toIso8601String(),
        ];
    }
}
