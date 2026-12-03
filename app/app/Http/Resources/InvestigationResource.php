<?php

namespace App\Http\Resources;

use App\Models\Investigation;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Investigation
 */
class InvestigationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'name' => $this->name,
            'default_unit' => $this->default_unit,
            'default_reference_range' => $this->default_reference_range,
            'active' => $this->active,
        ];
    }
}
