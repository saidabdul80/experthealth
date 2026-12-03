<?php

namespace App\Http\Resources;

use App\Models\Patient;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Patient
 */
class PatientResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'patient_number' => $this->patient_number,
            'name' => $this->name,
            'date_of_birth' => $this->date_of_birth->toDateString(),
            'age' => $this->ageInYears() >= 2 ? $this->ageInYears().' yrs' : $this->ageInMonths().' mo',
            'sex' => $this->sex->value,
            'phone' => $this->phone,
            'address' => $this->address,
            'has_portal_account' => $this->user_id !== null,
            'consultations_count' => $this->whenCounted('consultations'),
            'last_visit_at' => $this->whenHas('consultations_max_created_at'),
            'medical_histories' => MedicalHistoryResource::collection($this->whenLoaded('medicalHistories')),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
