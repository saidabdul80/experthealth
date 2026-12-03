<?php

namespace App\Http\Resources;

use App\Models\ConsultationInvestigation;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin ConsultationInvestigation
 */
class ConsultationInvestigationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'investigation_id' => $this->investigation_id,
            'name' => $this->investigation->name,
            'status' => $this->status->value,
            'result' => $this->result,
            'unit' => $this->unit,
            'reference_range' => $this->reference_range,
            'recorded_at' => $this->recorded_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
