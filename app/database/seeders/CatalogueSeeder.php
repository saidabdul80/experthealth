<?php

namespace Database\Seeders;

use App\Models\Disease;
use App\Models\Investigation;
use App\Models\Symptom;
use Illuminate\Database\Seeder;

/**
 * Illustrative catalogue for the academic prototype.
 */
class CatalogueSeeder extends Seeder
{
    private const array SYMPTOMS = [
        'fever' => 'Fever', 'headache' => 'Headache', 'chills' => 'Chills', 'sweating' => 'Sweating',
        'joint_pain' => 'Joint or body pain', 'fatigue' => 'Fatigue', 'vomiting' => 'Vomiting', 'nausea' => 'Nausea',
        'diarrhoea' => 'Diarrhoea', 'abdominal_pain' => 'Abdominal pain', 'constipation' => 'Constipation',
        'loss_of_appetite' => 'Loss of appetite', 'cough' => 'Cough', 'productive_cough' => 'Cough with sputum',
        'haemoptysis' => 'Coughing blood', 'night_sweats' => 'Night sweats', 'weight_loss' => 'Weight loss',
        'breathlessness' => 'Breathlessness', 'chest_pain' => 'Chest pain', 'sore_throat' => 'Sore throat',
        'runny_nose' => 'Runny nose', 'excessive_thirst' => 'Excessive thirst', 'frequent_urination' => 'Frequent urination',
        'painful_urination' => 'Painful urination', 'blurred_vision' => 'Blurred vision', 'flank_pain' => 'Flank pain',
        'pallor' => 'Pallor', 'dizziness' => 'Dizziness', 'palpitations' => 'Palpitations', 'neck_stiffness' => 'Neck stiffness',
        'altered_consciousness' => 'Altered consciousness', 'convulsions' => 'Convulsions', 'unable_to_drink' => 'Unable to drink',
    ];

    /** @var array<string, array{0: string, 1: list<string>}> */
    private const array DISEASES = [
        'malaria' => ['Malaria', ['fever', 'headache', 'chills', 'sweating', 'joint_pain', 'vomiting', 'fatigue']],
        'typhoid' => ['Typhoid fever', ['fever', 'headache', 'abdominal_pain', 'constipation', 'diarrhoea', 'loss_of_appetite']],
        'tuberculosis' => ['Tuberculosis', ['cough', 'productive_cough', 'haemoptysis', 'night_sweats', 'weight_loss', 'fever']],
        'diabetes' => ['Diabetes mellitus', ['excessive_thirst', 'frequent_urination', 'weight_loss', 'blurred_vision', 'fatigue']],
        'hypertension' => ['Hypertension', ['headache', 'dizziness', 'blurred_vision', 'palpitations']],
        'respiratory_infection' => ['Upper respiratory tract infection', ['cough', 'sore_throat', 'runny_nose', 'fever']],
        'urinary_tract_infection' => ['Urinary tract infection', ['painful_urination', 'frequent_urination', 'flank_pain', 'fever']],
        'gastroenteritis' => ['Gastroenteritis', ['diarrhoea', 'vomiting', 'nausea', 'abdominal_pain', 'fever']],
        'anaemia' => ['Anaemia', ['pallor', 'fatigue', 'dizziness', 'palpitations', 'breathlessness']],
        'pneumonia' => ['Pneumonia', ['cough', 'productive_cough', 'fever', 'breathlessness', 'chest_pain']],
    ];

    /** @var array<string, array{0: string, 1: string|null, 2: string|null}> */
    private const array INVESTIGATIONS = [
        'malaria_rdt' => ['Malaria rapid diagnostic test', null, 'negative'],
        'blood_film' => ['Blood film for malaria parasites', null, 'negative'],
        'full_blood_count' => ['Full blood count', null, null],
        'haemoglobin' => ['Haemoglobin', 'g/dL', '12.0-16.0'],
        'blood_culture' => ['Blood culture', null, 'no growth'],
        'stool_culture' => ['Stool culture', null, 'no growth'],
        'sputum_genexpert' => ['Sputum GeneXpert MTB', null, 'not detected'],
        'chest_xray' => ['Chest X-ray', null, null],
        'random_glucose' => ['Random blood glucose', 'mmol/L', '4.0-11.0'],
        'fasting_glucose' => ['Fasting blood glucose', 'mmol/L', '3.9-6.0'],
        'hba1c' => ['HbA1c', '%', '4.0-5.6'],
        'urinalysis' => ['Urinalysis', null, 'normal'],
        'urine_culture' => ['Urine culture', null, 'no growth'],
        'electrolytes' => ['Electrolytes and creatinine', null, null],
        'ecg' => ['Electrocardiogram', null, null],
    ];

    public function run(): void
    {
        foreach (self::SYMPTOMS as $code => $name) {
            Symptom::updateOrCreate(['code' => $code], ['name' => $name]);
        }

        foreach (self::INVESTIGATIONS as $code => [$name, $unit, $range]) {
            Investigation::updateOrCreate(['code' => $code], [
                'name' => $name,
                'default_unit' => $unit,
                'default_reference_range' => $range,
            ]);
        }

        $symptomIds = Symptom::query()->pluck('id', 'code');

        foreach (self::DISEASES as $code => [$name, $symptoms]) {
            $disease = Disease::updateOrCreate(['code' => $code], ['name' => $name]);
            $disease->symptoms()->sync(collect($symptoms)->mapWithKeys(fn (string $symptom): array => [
                $symptomIds[$symptom] => ['relationship' => 'supporting'],
            ])->all());
        }
    }
}
