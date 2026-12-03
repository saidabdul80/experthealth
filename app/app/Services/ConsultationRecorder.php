<?php

namespace App\Services;

use App\Enums\ConsultationStatus;
use App\Enums\FindingPresence;
use App\Enums\InvestigationStatus;
use App\Http\Requests\VitalRules;
use App\Models\Consultation;
use App\Models\ConsultationInvestigation;
use App\Models\User;
use App\Models\VitalSign;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;

/**
 * Writes clinical findings. Missing information stays unknown: nothing here ever
 * converts a blank into an absent finding.
 */
class ConsultationRecorder
{
    /**
     * @param  array<int, array<string, mixed>>  $symptoms
     */
    public function syncSymptoms(Consultation $consultation, array $symptoms): void
    {
        foreach ($symptoms as $symptom) {
            $isPresent = $symptom['presence'] === FindingPresence::Present->value;
            $days = $isPresent ? ($symptom['duration_days'] ?? null) : null;

            $consultation->symptoms()->updateOrCreate(
                ['symptom_id' => $symptom['symptom_id']],
                [
                    'presence' => $symptom['presence'],
                    'duration_days' => $days,
                    'duration' => $days === null ? null : $days.' '.($days === 1 ? 'day' : 'days'),
                    'severity' => $isPresent ? ($symptom['severity'] ?? null) : null,
                    'notes' => $symptom['notes'] ?? null,
                ],
            );
        }

        if ($symptoms !== []) {
            $this->markInProgress($consultation);
        }
    }

    /**
     * @param  array<string, mixed>  $vitals
     */
    public function recordVitals(Consultation $consultation, User $user, array $vitals): ?VitalSign
    {
        $measures = array_filter(
            Arr::only($vitals, VitalRules::MEASURES),
            fn (mixed $value): bool => $value !== null && $value !== '',
        );

        if ($measures === []) {
            return null;
        }

        $this->markInProgress($consultation);

        return $consultation->vitalSigns()->create([
            ...$measures,
            'recorded_by' => $user->id,
            'recorded_at' => isset($vitals['recorded_at']) ? Carbon::parse($vitals['recorded_at']) : now(),
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function recordInvestigation(Consultation $consultation, User $user, array $data, ?ConsultationInvestigation $record = null): ConsultationInvestigation
    {
        $isResulted = $data['status'] === InvestigationStatus::Resulted->value;
        $result = $isResulted ? ($data['result'] ?? null) : null;

        $attributes = [
            'status' => $data['status'],
            'result' => $result,
            'result_value' => is_numeric($result) ? (float) $result : null,
            'unit' => $data['unit'] ?? null,
            'reference_range' => $data['reference_range'] ?? null,
            'recorded_by' => $user->id,
            'recorded_at' => $isResulted ? Carbon::parse($data['recorded_at'] ?? now()) : null,
        ];

        $this->markInProgress($consultation);

        if ($record !== null) {
            $record->update($attributes);

            return $record;
        }

        return $consultation->investigations()->create([...$attributes, 'investigation_id' => $data['investigation_id']]);
    }

    private function markInProgress(Consultation $consultation): void
    {
        if ($consultation->status === ConsultationStatus::Draft) {
            $consultation->update(['status' => ConsultationStatus::InProgress]);
        }
    }
}
