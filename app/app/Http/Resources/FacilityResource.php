<?php

namespace App\Http\Resources;

use App\Models\HealthFacility;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin HealthFacility
 */
class FacilityResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'lga' => $this->lga,
            'address' => $this->address,
            'active' => $this->active,
            'staff_count' => $this->whenCounted('staff'),
            'patients_count' => $this->whenCounted('patients'),
        ];
    }
}
