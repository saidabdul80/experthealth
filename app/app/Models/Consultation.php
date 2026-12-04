<?php

namespace App\Models;

use App\Enums\ConsultationStatus;
use App\Enums\ReplyScope;
use Database\Factories\ConsultationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['patient_id', 'facility_id', 'staff_id', 'chief_complaint', 'history', 'examination_notes', 'status', 'completed_at'])]
class Consultation extends Model
{
    /** @use HasFactory<ConsultationFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<Patient, $this>
     */
    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    /**
     * @return BelongsTo<HealthFacility, $this>
     */
    public function facility(): BelongsTo
    {
        return $this->belongsTo(HealthFacility::class, 'facility_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function staff(): BelongsTo
    {
        return $this->belongsTo(User::class, 'staff_id');
    }

    /**
     * @return HasMany<VitalSign, $this>
     */
    public function vitalSigns(): HasMany
    {
        return $this->hasMany(VitalSign::class);
    }

    /**
     * @return HasOne<VitalSign, $this>
     */
    public function latestVitals(): HasOne
    {
        return $this->hasOne(VitalSign::class)->latestOfMany();
    }

    /**
     * @return HasMany<ConsultationSymptom, $this>
     */
    public function symptoms(): HasMany
    {
        return $this->hasMany(ConsultationSymptom::class);
    }

    /**
     * @return HasMany<ConsultationInvestigation, $this>
     */
    public function investigations(): HasMany
    {
        return $this->hasMany(ConsultationInvestigation::class);
    }

    /**
     * @return HasMany<AiConversation, $this>
     */
    public function conversations(): HasMany
    {
        return $this->hasMany(AiConversation::class);
    }

    /**
     * @return HasMany<AiAssessment, $this>
     */
    public function assessments(): HasMany
    {
        return $this->hasMany(AiAssessment::class);
    }

    /**
     * @return HasOne<AiAssessment, $this>
     */
    public function latestAssessment(): HasOne
    {
        return $this->hasOne(AiAssessment::class)->latestOfMany();
    }

    /**
     * Skips chat turns that made no assessment, such as a greeting.
     *
     * @return HasOne<AiAssessment, $this>
     */
    public function latestClinicalAssessment(): HasOne
    {
        return $this->hasOne(AiAssessment::class)->ofMany(
            ['id' => 'max'],
            fn (Builder $query): Builder => $query->where(fn (Builder $scope): Builder => $scope
                ->whereNull('scope')
                ->orWhere('scope', ReplyScope::Clinical)),
        );
    }

    /**
     * @return HasMany<RuleMatch, $this>
     */
    public function ruleMatches(): HasMany
    {
        return $this->hasMany(RuleMatch::class);
    }

    /**
     * @return HasMany<ClinicalDiagnosis, $this>
     */
    public function clinicalDiagnoses(): HasMany
    {
        return $this->hasMany(ClinicalDiagnosis::class);
    }

    /**
     * @return HasOne<ClinicalDiagnosis, $this>
     */
    public function currentDiagnosis(): HasOne
    {
        return $this->hasOne(ClinicalDiagnosis::class)->latestOfMany();
    }

    public function isOpen(): bool
    {
        return $this->status->isOpen();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ConsultationStatus::class,
            'completed_at' => 'datetime',
        ];
    }
}
