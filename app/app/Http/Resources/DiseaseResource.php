<?php

namespace App\Http\Resources;

use App\Models\Disease;
use App\Models\DiseaseSymptom;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Disease
 */
class DiseaseResource extends JsonResource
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
            'description' => $this->description,
            'active' => $this->active,
            'symptoms' => $this->whenLoaded('diseaseSymptoms', fn () => $this->diseaseSymptoms->map(fn (DiseaseSymptom $link): array => [
                'symptom_id' => $link->symptom_id,
                'name' => $link->symptom->name,
                'relationship' => $link->relationship,
            ])),
            'rules_count' => $this->whenCounted('rules'),
        ];
    }
}
