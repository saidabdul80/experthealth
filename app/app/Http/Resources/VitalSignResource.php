<?php

namespace App\Http\Resources;

use App\Models\VitalSign;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin VitalSign
 */
class VitalSignResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'temperature_c' => $this->temperature_c === null ? null : (float) $this->temperature_c,
            'systolic_bp' => $this->systolic_bp,
            'diastolic_bp' => $this->diastolic_bp,
            'pulse' => $this->pulse,
            'respiratory_rate' => $this->respiratory_rate,
            'spo2' => $this->spo2,
            'weight_kg' => $this->weight_kg === null ? null : (float) $this->weight_kg,
            'height_cm' => $this->height_cm === null ? null : (float) $this->height_cm,
            'recorded_at' => $this->recorded_at->toIso8601String(),
        ];
    }
}
