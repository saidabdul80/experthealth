<?php

namespace App\Http\Resources;

use App\Models\ConsultationSymptom;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin ConsultationSymptom
 */
class ConsultationSymptomResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'symptom_id' => $this->symptom_id,
            'code' => $this->symptom->code,
            'name' => $this->symptom->name,
            'presence' => $this->presence->value,
            'duration_days' => $this->duration_days,
            'severity' => $this->severity?->value,
            'notes' => $this->notes,
        ];
    }
}
