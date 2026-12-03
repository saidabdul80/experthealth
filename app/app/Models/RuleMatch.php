<?php

namespace App\Models;

use App\Enums\RuleOutcome;
use Database\Factories\RuleMatchFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['consultation_id', 'diagnosis_rule_id', 'assessment_id', 'evidence', 'outcome'])]
class RuleMatch extends Model
{
    /** @use HasFactory<RuleMatchFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<Consultation, $this>
     */
    public function consultation(): BelongsTo
    {
        return $this->belongsTo(Consultation::class);
    }

    /**
     * @return BelongsTo<DiagnosisRule, $this>
     */
    public function rule(): BelongsTo
    {
        return $this->belongsTo(DiagnosisRule::class, 'diagnosis_rule_id');
    }

    /**
     * @return BelongsTo<AiAssessment, $this>
     */
    public function assessment(): BelongsTo
    {
        return $this->belongsTo(AiAssessment::class, 'assessment_id');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'evidence' => 'array',
            'outcome' => RuleOutcome::class,
        ];
    }
}
