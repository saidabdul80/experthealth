<?php

namespace App\Models;

use App\Enums\FindingPresence;
use App\Enums\Severity;
use Database\Factories\ConsultationSymptomFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['consultation_id', 'symptom_id', 'presence', 'duration_days', 'duration', 'severity', 'notes'])]
class ConsultationSymptom extends Model
{
    /** @use HasFactory<ConsultationSymptomFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<Consultation, $this>
     */
    public function consultation(): BelongsTo
    {
        return $this->belongsTo(Consultation::class);
    }

    /**
     * @return BelongsTo<Symptom, $this>
     */
    public function symptom(): BelongsTo
    {
        return $this->belongsTo(Symptom::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'presence' => FindingPresence::class,
            'severity' => Severity::class,
        ];
    }
}
