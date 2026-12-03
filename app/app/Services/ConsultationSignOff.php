<?php

namespace App\Services;

use App\Enums\ConsultationStatus;
use App\Enums\ReviewDecision;
use App\Models\ClinicalDiagnosis;
use App\Models\Consultation;
use App\Models\User;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Clinical decisions are always entered by a person. AI output is only ever
 * referenced by one.
 */
class ConsultationSignOff
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function record(Consultation $consultation, User $clinician, array $data): ClinicalDiagnosis
    {
        return $this->locked($consultation, function (Consultation $locked) use ($clinician, $data): ClinicalDiagnosis {
            $this->ensureOpen($locked);

            $diagnosis = $locked->currentDiagnosis()->first() ?? new ClinicalDiagnosis(['consultation_id' => $locked->id]);
            $diagnosis->fill($this->attributes($clinician, $data))->save();

            if ($locked->status !== ConsultationStatus::AwaitingReview) {
                $locked->update(['status' => ConsultationStatus::AwaitingReview]);
            }

            return $diagnosis;
        });
    }

    public function complete(Consultation $consultation): void
    {
        $this->locked($consultation, function (Consultation $locked): void {
            $this->ensureOpen($locked);

            if (! $locked->clinicalDiagnoses()->exists()) {
                throw ValidationException::withMessages([
                    'consultation' => 'Record the clinical decision before completing this consultation.',
                ]);
            }

            $locked->update(['status' => ConsultationStatus::Completed, 'completed_at' => now()]);
        });
    }

    public function release(Consultation $consultation, User $clinician): ClinicalDiagnosis
    {
        return $this->locked($consultation, function (Consultation $locked) use ($clinician): ClinicalDiagnosis {
            $diagnosis = $locked->currentDiagnosis()->firstOrFail();

            if (blank($diagnosis->approved_advice)) {
                throw ValidationException::withMessages([
                    'approved_advice' => 'Add approved patient advice before releasing. Use an amendment to add it.',
                ]);
            }

            if ($diagnosis->released_at === null) {
                $diagnosis->update(['released_at' => now(), 'released_by' => $clinician->id]);
            }

            return $diagnosis;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function amend(Consultation $consultation, User $clinician, array $data, string $reason): ClinicalDiagnosis
    {
        return $this->locked($consultation, function (Consultation $locked) use ($clinician, $data, $reason): ClinicalDiagnosis {
            $current = $locked->currentDiagnosis()->firstOrFail();

            return $locked->clinicalDiagnoses()->create([
                ...$this->attributes($clinician, $data),
                'amends_id' => $current->id,
                'amendment_reason' => $reason,
            ]);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function attributes(User $clinician, array $data): array
    {
        $isManual = $data['review_decision'] === ReviewDecision::Manual->value;

        return [
            'disease_id' => $data['disease_id'] ?? null,
            'diagnosis_text' => $data['diagnosis_text'],
            'review_decision' => $data['review_decision'],
            'ai_assessment_id' => $isManual ? null : $data['ai_assessment_id'],
            'reasoning' => $data['reasoning'] ?? null,
            'management_plan' => $data['management_plan'] ?? null,
            'referral' => $data['referral'] ?? null,
            'approved_advice' => $data['approved_advice'] ?? null,
            'reviewed_by' => $clinician->id,
            'reviewed_at' => now(),
        ];
    }

    private function ensureOpen(Consultation $consultation): void
    {
        abort_unless($consultation->isOpen(), 409, 'This consultation was completed by someone else.');
    }

    /**
     * @template TResult
     *
     * @param  Closure(Consultation): TResult  $callback
     * @return TResult
     */
    private function locked(Consultation $consultation, Closure $callback): mixed
    {
        return DB::transaction(fn (): mixed => $callback(
            Consultation::query()->lockForUpdate()->findOrFail($consultation->id),
        ));
    }
}
