<?php

namespace Database\Seeders;

use App\Enums\RuleCategory;
use App\Enums\RuleStatus;
use App\Models\DiagnosisRule;
use App\Models\Disease;
use Illuminate\Database\Seeder;

/**
 * Illustrative rules that nobody has clinically reviewed. They stay in demo
 * status, which is always labelled and can be switched off in configuration.
 */
class DemoRuleSeeder extends Seeder
{
    private const string SOURCE = 'Illustrative demo rule. Not clinically reviewed.';

    public function run(): void
    {
        $diseases = Disease::query()->pluck('id', 'code');

        foreach ($this->rules() as $priority => $rule) {
            DiagnosisRule::firstOrCreate(['rule_key' => $rule['key'], 'version' => 1], [
                'disease_id' => isset($rule['disease']) ? $diseases[$rule['disease']] : null,
                'category' => $rule['category'] ?? RuleCategory::Diagnostic,
                'name' => $rule['name'],
                'conditions' => $rule['conditions'],
                'output' => [
                    'summary' => $rule['summary'],
                    'urgency' => $rule['urgency'] ?? 'routine_review',
                    'suggested_investigations' => $rule['tests'] ?? [],
                    'considerations' => $rule['considerations'] ?? [],
                ],
                'priority' => ($priority + 1) * 10,
                'status' => $rule['status'] ?? RuleStatus::Demo,
                'source_reference' => self::SOURCE,
            ]);
        }
    }

    /**
     * @return array{field: string, operator: string, value: string}
     */
    private function present(string $symptom): array
    {
        return ['field' => "symptoms.{$symptom}", 'operator' => 'eq', 'value' => 'present'];
    }

    /**
     * @return array{field: string, operator: string, value: mixed}
     */
    private function when(string $field, string $operator, mixed $value): array
    {
        return ['field' => $field, 'operator' => $operator, 'value' => $value];
    }

    /**
     * @return array<string, mixed>
     */
    private function feverish(): array
    {
        return ['any' => [$this->present('fever'), $this->when('vitals.temperature_c', 'gte', 37.5)]];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function rules(): array
    {
        return [
            [
                'key' => 'suspected_malaria', 'disease' => 'malaria', 'name' => 'Suspected malaria', 'urgency' => 'prompt_review',
                'conditions' => ['all' => [$this->feverish(), $this->present('headache'), $this->present('chills')]],
                'summary' => 'Findings are compatible with malaria. Symptoms alone cannot confirm it.',
                'tests' => ['malaria_rdt', 'blood_film'],
                'considerations' => ['Consider parasitological testing before any treatment decision.', 'Check for danger signs of severe malaria.'],
            ],
            [
                'key' => 'malaria_test_positive', 'disease' => 'malaria', 'name' => 'Positive malaria test', 'urgency' => 'prompt_review',
                'conditions' => ['any' => [$this->when('investigations.malaria_rdt.result', 'eq', 'positive'), $this->when('investigations.blood_film.result', 'eq', 'positive')]],
                'summary' => 'A recorded malaria test is positive. Interpret it with the clinical picture.',
                'considerations' => ['Assess severity and consider other causes of fever that may coexist.'],
            ],
            [
                'key' => 'suspected_typhoid', 'disease' => 'typhoid', 'name' => 'Suspected typhoid fever', 'urgency' => 'prompt_review',
                'conditions' => ['all' => [$this->feverish(), $this->present('abdominal_pain'), $this->when('symptoms.fever.duration_days', 'gte', 5), ['any' => [$this->present('headache'), $this->present('constipation'), $this->present('loss_of_appetite')]]]],
                'summary' => 'Prolonged fever with abdominal symptoms is compatible with enteric fever.',
                'tests' => ['blood_culture', 'full_blood_count'],
                'considerations' => ['Culture is preferred where available.'],
            ],
            [
                'key' => 'presumptive_tuberculosis', 'disease' => 'tuberculosis', 'name' => 'Presumptive tuberculosis', 'urgency' => 'prompt_review',
                'conditions' => ['all' => [$this->present('cough'), $this->when('symptoms.cough.duration_days', 'gte', 14), ['any' => [$this->present('night_sweats'), $this->present('weight_loss'), $this->present('haemoptysis'), $this->present('fever')]]]],
                'summary' => 'Cough lasting two weeks or more with a constitutional symptom needs tuberculosis evaluation.',
                'tests' => ['sputum_genexpert', 'chest_xray'],
                'considerations' => ['Consider infection control precautions while evaluating.'],
            ],
            [
                'key' => 'suspected_diabetes', 'disease' => 'diabetes', 'name' => 'Suspected diabetes mellitus',
                'conditions' => ['any' => [
                    ['all' => [$this->present('excessive_thirst'), $this->present('frequent_urination')]],
                    $this->when('investigations.fasting_glucose.value', 'gte', 7),
                    $this->when('investigations.random_glucose.value', 'gte', 11.1),
                ]],
                'summary' => 'Symptoms or a glucose result suggest diabetes. Confirm with appropriate testing.',
                'tests' => ['fasting_glucose', 'hba1c'],
                'considerations' => ['A single result without symptoms should be repeated.'],
            ],
            [
                'key' => 'elevated_blood_pressure', 'disease' => 'hypertension', 'name' => 'Repeated elevated blood pressure',
                'conditions' => ['all' => [$this->when('vitals.bp_reading_count', 'gte', 2), $this->when('vitals.elevated_bp_reading_count', 'gte', 2), $this->when('patient.age_years', 'gte', 18)]],
                'summary' => 'Two or more elevated readings were recorded. Hypertension needs properly repeated measurement.',
                'tests' => ['urinalysis', 'electrolytes', 'ecg'],
                'considerations' => ['Confirm on separate occasions where possible.', 'Chest pain is not evidence of hypertension and needs its own assessment.'],
            ],
            [
                'key' => 'upper_respiratory_infection', 'disease' => 'respiratory_infection', 'name' => 'Upper respiratory infection pattern',
                'conditions' => ['all' => [$this->present('cough'), ['any' => [$this->present('sore_throat'), $this->present('runny_nose')]], $this->when('symptoms.cough.duration_days', 'lt', 14)]],
                'summary' => 'Short-duration cough with upper airway symptoms suggests an upper respiratory infection.',
                'considerations' => ['Look for signs of lower respiratory involvement.'],
            ],
            [
                'key' => 'urinary_tract_infection', 'disease' => 'urinary_tract_infection', 'name' => 'Suspected urinary tract infection',
                'conditions' => ['all' => [$this->present('painful_urination'), ['any' => [$this->present('frequent_urination'), $this->present('flank_pain'), $this->present('fever')]]]],
                'summary' => 'Urinary symptoms are compatible with a urinary tract infection.',
                'tests' => ['urinalysis', 'urine_culture'],
                'considerations' => ['Flank pain with fever may indicate upper tract involvement.'],
            ],
            [
                'key' => 'acute_gastroenteritis', 'disease' => 'gastroenteritis', 'name' => 'Acute gastroenteritis pattern',
                'conditions' => ['all' => [$this->present('diarrhoea'), ['any' => [$this->present('vomiting'), $this->present('abdominal_pain'), $this->present('nausea')]]]],
                'summary' => 'Diarrhoea with abdominal symptoms is compatible with gastroenteritis.',
                'tests' => ['electrolytes'],
                'considerations' => ['Assess hydration status.'],
            ],
            [
                'key' => 'suspected_anaemia', 'disease' => 'anaemia', 'name' => 'Suspected anaemia',
                'conditions' => ['any' => [
                    ['all' => [$this->present('pallor'), ['any' => [$this->present('fatigue'), $this->present('dizziness'), $this->present('palpitations')]]]],
                    $this->when('investigations.haemoglobin.value', 'lt', 11),
                ]],
                'summary' => 'Findings suggest anaemia. The cause still needs to be identified.',
                'tests' => ['haemoglobin', 'full_blood_count'],
                'considerations' => ['Consider malaria and nutritional causes.'],
            ],
            [
                'key' => 'suspected_pneumonia', 'disease' => 'pneumonia', 'name' => 'Suspected pneumonia', 'urgency' => 'prompt_review',
                'conditions' => ['all' => [$this->feverish(), $this->present('cough'), ['any' => [$this->present('breathlessness'), $this->present('chest_pain'), $this->when('vitals.respiratory_rate', 'gte', 24), $this->when('vitals.spo2', 'lt', 94)]]]],
                'summary' => 'Fever and cough with a respiratory sign are compatible with pneumonia.',
                'tests' => ['chest_xray', 'full_blood_count'],
                'considerations' => ['Assess oxygen saturation and severity early.'],
            ],
            [
                'key' => 'low_oxygen_warning', 'category' => RuleCategory::Safety, 'name' => 'Reduced oxygen saturation', 'urgency' => 'prompt_review',
                'conditions' => ['all' => [$this->when('vitals.spo2', 'between', [90, 93])]],
                'summary' => 'Oxygen saturation is between 90 and 93 percent. Reassess breathing promptly.',
            ],
            [
                'key' => 'dehydration_risk', 'category' => RuleCategory::Safety, 'name' => 'Possible significant dehydration', 'urgency' => 'prompt_review', 'status' => RuleStatus::InReview,
                'conditions' => ['all' => [$this->present('diarrhoea'), $this->present('vomiting'), $this->when('vitals.pulse', 'gte', 110)]],
                'summary' => 'Fluid losses with a fast pulse. Assess hydration promptly.',
            ],
        ];
    }
}
