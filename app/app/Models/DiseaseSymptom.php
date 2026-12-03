<?php

namespace App\Models;

use Database\Factories\DiseaseSymptomFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['disease_id', 'symptom_id', 'relationship'])]
class DiseaseSymptom extends Model
{
    /** @use HasFactory<DiseaseSymptomFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<Disease, $this>
     */
    public function disease(): BelongsTo
    {
        return $this->belongsTo(Disease::class);
    }

    /**
     * @return BelongsTo<Symptom, $this>
     */
    public function symptom(): BelongsTo
    {
        return $this->belongsTo(Symptom::class);
    }
}
