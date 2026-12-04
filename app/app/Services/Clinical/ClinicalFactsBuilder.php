<?php

namespace App\Services\Clinical;

use App\Enums\InvestigationStatus;
use App\Models\Consultation;

/**
 * Flattens a consultation into the allowlisted facts that rules may read.
 */
class ClinicalFactsBuilder
{
    /**
     * Relations that must be loaded before facts are built.
     */
    public const array RELATIONS = [
        'patient.medicalHistories',
        'symptoms.symptom',
        'vitalSigns',
        'investigations.investigation',
    ];

    public function fromConsultation(Consultation $consultation): ClinicalFacts
    {
        $consultation->loadMissing(self::RELATIONS);

        return ClinicalFacts::fromArray([
            ...$this->patientFacts($consultation),
            ...$this->symptomFacts($consultation),
            ...$this->vitalFacts($consultation),
            ...$this->investigationFacts($consultation),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function patientFacts(Consultation $consultation): array
    {
        return [
            'patient.age_years' => $consultation->patient->ageInYears(),
            'patient.age_months' => $consultation->patient->ageInMonths(),
            'patient.sex' => $consultation->patient->sex->value,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function symptomFacts(Consultation $consultation): array
    {
        $facts = [];

        foreach ($consultation->symptoms as $finding) {
            $field = 'symptoms.'.$finding->symptom->code;
            $facts[$field] = $finding->presence->value;

            if ($finding->presence->value === 'present') {
                $facts[$field.'.severity'] = $finding->severity?->value;
                $facts[$field.'.duration_days'] = $finding->duration_days;
            }
        }

        return $facts;
    }

    /**
     * Each measurement uses its most recent recorded value.
     *
     * @return array<string, mixed>
     */
    private function vitalFacts(Consultation $consultation): array
    {
        $facts = [];
        $readings = $consultation->vitalSigns->sortBy([['recorded_at', 'desc'], ['id', 'desc']])->values();

        foreach (['temperature_c', 'systolic_bp', 'diastolic_bp', 'pulse', 'respiratory_rate', 'spo2', 'weight_kg', 'height_cm'] as $measure) {
            $latest = $readings->firstWhere(fn ($reading): bool => $reading->{$measure} !== null);

            if ($latest !== null) {
                $facts['vitals.'.$measure] = (float) $latest->{$measure};
            }
        }

        $pressures = $readings->filter(fn ($reading): bool => $reading->systolic_bp !== null && $reading->diastolic_bp !== null);

        if ($pressures->isNotEmpty()) {
            $facts['vitals.bp_reading_count'] = $pressures->count();
            $facts['vitals.elevated_bp_reading_count'] = $pressures
                ->filter(fn ($reading): bool => $reading->systolic_bp >= (int) config('clinical.elevated_blood_pressure.systolic')
                    || $reading->diastolic_bp >= (int) config('clinical.elevated_blood_pressure.diastolic'))
                ->count();
        }

        return $facts;
    }

    /**
     * @return array<string, mixed>
     */
    private function investigationFacts(Consultation $consultation): array
    {
        $facts = [];
        $records = $consultation->investigations
            ->reject(fn ($record): bool => $record->status === InvestigationStatus::Cancelled)
            ->sortBy('id');

        foreach ($records as $record) {
            $field = 'investigations.'.$record->investigation->code;
            $facts[$field.'.status'] = $record->status->value;

            if ($record->status === InvestigationStatus::Resulted) {
                $facts[$field.'.result'] = $record->result;
                $facts[$field.'.value'] = $record->result_value === null ? null : (float) $record->result_value;
            }
        }

        return $facts;
    }
}
