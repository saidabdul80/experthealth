<?php

namespace App\Models;

use App\Enums\ReviewDecision;
use Database\Factories\ClinicalDiagnosisFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['consultation_id', 'disease_id', 'diagnosis_text', 'ai_assessment_id', 'review_decision', 'reasoning', 'management_plan', 'referral', 'approved_advice', 'reviewed_by', 'reviewed_at', 'released_at', 'released_by', 'amends_id', 'amendment_reason'])]
class ClinicalDiagnosis extends Model
{
    /** @use HasFactory<ClinicalDiagnosisFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<Consultation, $this>
     */
    public function consultation(): BelongsTo
    {
        return $this->belongsTo(Consultation::class);
    }

    /**
     * @return BelongsTo<Disease, $this>
     */
    public function disease(): BelongsTo
    {
        return $this->belongsTo(Disease::class);
    }

    /**
     * @return BelongsTo<AiAssessment, $this>
     */
    public function assessment(): BelongsTo
    {
        return $this->belongsTo(AiAssessment::class, 'ai_assessment_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /**
     * @return BelongsTo<ClinicalDiagnosis, $this>
     */
    public function amends(): BelongsTo
    {
        return $this->belongsTo(ClinicalDiagnosis::class, 'amends_id');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'review_decision' => ReviewDecision::class,
            'reviewed_at' => 'datetime',
            'released_at' => 'datetime',
        ];
    }
}
