<?php

namespace App\Services\Clinical;

use App\Models\Investigation;
use App\Models\Symptom;

/**
 * The only fields a rule may reference, with the value type each one holds.
 *
 * @phpstan-type Field array{field: string, label: string, group: string, type: 'choice'|'number'|'text', options: list<string>}
 */
class RuleFieldCatalogue
{
    private const array VITALS = [
        'temperature_c' => 'Temperature (°C)',
        'systolic_bp' => 'Systolic BP (mmHg)',
        'diastolic_bp' => 'Diastolic BP (mmHg)',
        'pulse' => 'Pulse (per minute)',
        'respiratory_rate' => 'Respiratory rate (per minute)',
        'spo2' => 'Oxygen saturation (%)',
        'weight_kg' => 'Weight (kg)',
        'height_cm' => 'Height (cm)',
        'bp_reading_count' => 'Number of BP readings',
        'elevated_bp_reading_count' => 'Number of elevated BP readings',
    ];

    /**
     * @return array<string, Field>
     */
    public function all(): array
    {
        $fields = [
            $this->number('patient.age_years', 'Age in years', 'Patient'),
            $this->number('patient.age_months', 'Age in months', 'Patient'),
            $this->choice('patient.sex', 'Sex', 'Patient', ['female', 'male']),
        ];

        foreach (self::VITALS as $code => $label) {
            $fields[] = $this->number("vitals.{$code}", $label, 'Vital signs');
        }

        foreach (Symptom::query()->orderBy('name')->get(['code', 'name']) as $symptom) {
            $fields[] = $this->choice("symptoms.{$symptom->code}", $symptom->name, 'Symptoms', ['present', 'absent']);
            $fields[] = $this->choice("symptoms.{$symptom->code}.severity", "{$symptom->name}: severity", 'Symptoms', ['mild', 'moderate', 'severe']);
            $fields[] = $this->number("symptoms.{$symptom->code}.duration_days", "{$symptom->name}: duration (days)", 'Symptoms');
        }

        foreach (Investigation::query()->orderBy('name')->get(['code', 'name']) as $investigation) {
            $fields[] = $this->text("investigations.{$investigation->code}.result", "{$investigation->name}: result", 'Investigations');
            $fields[] = $this->number("investigations.{$investigation->code}.value", "{$investigation->name}: numeric value", 'Investigations');
            $fields[] = $this->choice("investigations.{$investigation->code}.status", "{$investigation->name}: status", 'Investigations', ['requested', 'resulted']);
        }

        return array_column($fields, null, 'field');
    }

    /**
     * @return array<string, string>
     */
    public function labels(): array
    {
        return array_map(fn (array $field): string => $field['label'], $this->all());
    }

    /**
     * @return Field
     */
    private function number(string $field, string $label, string $group): array
    {
        return ['field' => $field, 'label' => $label, 'group' => $group, 'type' => 'number', 'options' => []];
    }

    /**
     * @return Field
     */
    private function text(string $field, string $label, string $group): array
    {
        return ['field' => $field, 'label' => $label, 'group' => $group, 'type' => 'text', 'options' => []];
    }

    /**
     * @param  list<string>  $options
     * @return Field
     */
    private function choice(string $field, string $label, string $group, array $options): array
    {
        return ['field' => $field, 'label' => $label, 'group' => $group, 'type' => 'choice', 'options' => $options];
    }
}
