<?php

namespace Database\Seeders;

use App\Enums\ConsultationStatus;
use App\Enums\HistoryType;
use App\Enums\MessageRole;
use App\Enums\ReviewDecision;
use App\Enums\Sex;
use App\Enums\Urgency;
use App\Models\AiAssessment;
use App\Models\AiConversation;
use App\Models\Consultation;
use App\Models\Disease;
use App\Models\HealthFacility;
use App\Models\Investigation;
use App\Models\KnowledgeChunk;
use App\Models\Patient;
use App\Models\Symptom;
use App\Models\User;
use App\Services\Clinical\ClinicalPictureService;
use App\Services\Clinical\RuleEvaluation;
use App\Services\Clinical\SafetyAlert;
use App\Services\ConsultationRecorder;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Invented patients and visits spread over the last twelve weeks.
 */
class DemoConsultationSeeder extends Seeder
{
    private const array NAMES = [
        ['Aisha Bello', 'female', 34], ['Musa Abdullahi', 'male', 52], ['Zainab Umar', 'female', 8], ['Sani Lawal', 'male', 41],
        ['Hauwa Garba', 'female', 27], ['Yusuf Danjuma', 'male', 63], ['Fatima Shehu', 'female', 19], ['Bashir Argungu', 'male', 36],
        ['Maryam Idris', 'female', 45], ['Kabiru Sule', 'male', 5], ['Rakiya Tukur', 'female', 58], ['Nasiru Bawa', 'male', 30],
        ['Ladi Haruna', 'female', 72], ['Umar Faruk', 'male', 22], ['Asabe Yahaya', 'female', 39], ['Shehu Magaji', 'male', 48],
        ['Grace Audu', 'female', 31], ['Peter Zakari', 'male', 26], ['Binta Salihu', 'female', 14], ['Ali Dikko', 'male', 67],
    ];

    /** @var list<array{complaint: string, symptoms: array<string, int>, absent: list<string>, vitals: array<string, int|float>, disease: string, diagnosis: string, test: array{0: string, 1: string}|null, advice: string}> */
    private const array CASES = [
        ['complaint' => 'Fever, headache and chills', 'symptoms' => ['fever' => 3, 'headache' => 3, 'chills' => 2, 'joint_pain' => 2], 'absent' => ['cough', 'neck_stiffness'], 'vitals' => ['temperature_c' => 38.9, 'systolic_bp' => 118, 'diastolic_bp' => 74, 'pulse' => 96, 'respiratory_rate' => 18, 'spo2' => 98], 'disease' => 'malaria', 'diagnosis' => 'Malaria, rapid test positive', 'test' => ['malaria_rdt', 'positive'], 'advice' => 'Take the treatment given by your clinician exactly as explained. Drink plenty of fluids. Come back at once if you vomit repeatedly, become confused or feel worse.'],
        ['complaint' => 'Cough and sore throat', 'symptoms' => ['cough' => 4, 'sore_throat' => 4, 'runny_nose' => 5], 'absent' => ['breathlessness', 'chest_pain'], 'vitals' => ['temperature_c' => 37.4, 'pulse' => 82, 'respiratory_rate' => 17, 'spo2' => 98], 'disease' => 'respiratory_infection', 'diagnosis' => 'Upper respiratory tract infection', 'test' => null, 'advice' => 'Rest and drink fluids. Come back if you have trouble breathing, or if the cough lasts more than two weeks.'],
        ['complaint' => 'Loose stool and vomiting', 'symptoms' => ['diarrhoea' => 2, 'vomiting' => 1, 'abdominal_pain' => 2], 'absent' => ['fever', 'unable_to_drink'], 'vitals' => ['temperature_c' => 37.1, 'systolic_bp' => 108, 'diastolic_bp' => 70, 'pulse' => 98, 'respiratory_rate' => 18, 'spo2' => 99], 'disease' => 'gastroenteritis', 'diagnosis' => 'Acute gastroenteritis without dehydration', 'test' => null, 'advice' => 'Take the oral rehydration drink as shown to you. Come back if you cannot drink, feel faint or see blood in the stool.'],
        ['complaint' => 'Frequent urination and thirst', 'symptoms' => ['frequent_urination' => 30, 'excessive_thirst' => 30, 'fatigue' => 20], 'absent' => ['painful_urination'], 'vitals' => ['temperature_c' => 36.8, 'systolic_bp' => 132, 'diastolic_bp' => 84, 'pulse' => 80, 'weight_kg' => 82.5], 'disease' => 'diabetes', 'diagnosis' => 'Type 2 diabetes, confirmed on repeat testing', 'test' => ['fasting_glucose', '9.4'], 'advice' => 'Attend the diabetes clinic as arranged. Bring your results with you. Come back at once if you vomit, feel very drowsy or breathe fast.'],
        ['complaint' => 'Painful urination', 'symptoms' => ['painful_urination' => 3, 'frequent_urination' => 3], 'absent' => ['flank_pain', 'fever'], 'vitals' => ['temperature_c' => 37.0, 'systolic_bp' => 116, 'diastolic_bp' => 72, 'pulse' => 78], 'disease' => 'urinary_tract_infection', 'diagnosis' => 'Lower urinary tract infection', 'test' => ['urinalysis', 'nitrites positive'], 'advice' => 'Drink enough water and follow the plan your clinician explained. Come back if you get fever or pain in your side.'],
        ['complaint' => 'Tiredness and dizziness', 'symptoms' => ['fatigue' => 21, 'dizziness' => 14, 'pallor' => 10], 'absent' => ['chest_pain'], 'vitals' => ['temperature_c' => 36.7, 'systolic_bp' => 110, 'diastolic_bp' => 68, 'pulse' => 92, 'spo2' => 98], 'disease' => 'anaemia', 'diagnosis' => 'Moderate anaemia, cause under investigation', 'test' => ['haemoglobin', '8.9'], 'advice' => 'Complete the blood tests requested. Come back if you are short of breath, faint or have chest pain.'],
        ['complaint' => 'Fever, cough and fast breathing', 'symptoms' => ['fever' => 4, 'cough' => 5, 'productive_cough' => 3, 'breathlessness' => 2], 'absent' => ['haemoptysis'], 'vitals' => ['temperature_c' => 38.7, 'systolic_bp' => 112, 'diastolic_bp' => 70, 'pulse' => 108, 'respiratory_rate' => 26, 'spo2' => 92], 'disease' => 'pneumonia', 'diagnosis' => 'Community-acquired pneumonia', 'test' => ['chest_xray', 'right lower zone consolidation'], 'advice' => 'Complete the treatment you were given and attend your review in two days. Come back at once if breathing gets harder.'],
        ['complaint' => 'Headache, blood pressure check', 'symptoms' => ['headache' => 7, 'dizziness' => 5], 'absent' => ['chest_pain', 'blurred_vision'], 'vitals' => ['temperature_c' => 36.6, 'systolic_bp' => 158, 'diastolic_bp' => 98, 'pulse' => 84], 'disease' => 'hypertension', 'diagnosis' => 'Hypertension, confirmed on repeated readings', 'test' => ['urinalysis', 'normal'], 'advice' => 'Attend your blood pressure review. Reduce salt. Come back at once for chest pain, weakness or sudden vision changes.'],
        ['complaint' => 'Cough for a month with weight loss', 'symptoms' => ['cough' => 30, 'weight_loss' => 30, 'night_sweats' => 21], 'absent' => ['haemoptysis'], 'vitals' => ['temperature_c' => 37.6, 'pulse' => 90, 'respiratory_rate' => 20, 'spo2' => 96, 'weight_kg' => 51.0], 'disease' => 'tuberculosis', 'diagnosis' => 'Pulmonary tuberculosis, GeneXpert detected', 'test' => ['sputum_genexpert', 'MTB detected'], 'advice' => 'Attend the TB clinic as arranged. Cover your mouth when you cough and keep rooms well ventilated.'],
        ['complaint' => 'Fever and abdominal pain', 'symptoms' => ['fever' => 7, 'abdominal_pain' => 5, 'headache' => 6, 'loss_of_appetite' => 5], 'absent' => ['diarrhoea'], 'vitals' => ['temperature_c' => 39.1, 'systolic_bp' => 110, 'diastolic_bp' => 70, 'pulse' => 88, 'spo2' => 98], 'disease' => 'typhoid', 'diagnosis' => 'Enteric fever, culture positive', 'test' => ['blood_culture', 'Salmonella Typhi isolated'], 'advice' => 'Follow the treatment plan you were given. Wash your hands and drink safe water. Come back at once for severe stomach pain or bleeding.'],
    ];

    private ConsultationRecorder $recorder;

    public function run(ConsultationRecorder $recorder, ClinicalPictureService $pictures): void
    {
        if (Patient::query()->exists()) {
            return;
        }

        $this->recorder = $recorder;
        $patients = $this->seedPatients();

        $this->seedCompletedVisits($patients);
        $this->seedUrgentVisit($patients[5], $pictures);
        $this->seedAwaitingReview($patients[7]);
        $this->seedShowcase($patients[0], $pictures);
    }

    /**
     * @return list<Patient>
     */
    private function seedPatients(): array
    {
        $facilities = HealthFacility::query()->orderBy('id')->pluck('id')->values();
        $patients = [];

        foreach (self::NAMES as $index => [$name, $sex, $age]) {
            $facility = $index < 10 ? 0 : ($index < 16 ? 1 : 2);

            $patients[] = Patient::create([
                'facility_id' => $facilities[$facility],
                'name' => $name,
                'sex' => Sex::from($sex),
                'date_of_birth' => now()->subYears($age)->subDays(40 + $index * 9)->toDateString(),
                'phone' => sprintf('0800000%04d', $index + 1),
                'address' => 'Demo address '.($index + 1),
                'created_at' => now()->subWeeks(13),
            ]);
        }

        $patients[0]->update(['user_id' => User::query()->where('email', 'patient@demo.test')->value('id')]);
        $patients[0]->medicalHistories()->createMany([
            ['type' => HistoryType::Allergy, 'description' => 'Reports a rash after a sulfa medicine'],
            ['type' => HistoryType::Condition, 'description' => 'Seasonal asthma, no recent attacks'],
        ]);
        $patients[5]->medicalHistories()->create(['type' => HistoryType::Condition, 'description' => 'Hypertension for six years']);
        $patients[1]->medicalHistories()->create(['type' => HistoryType::Medication, 'description' => 'Takes a daily blood pressure tablet, name unknown']);

        return $patients;
    }

    /**
     * @param  list<Patient>  $patients
     */
    private function seedCompletedVisits(array $patients): void
    {
        // Common presentations repeat more often than rare ones.
        $pattern = [0, 1, 0, 2, 7, 0, 4, 6, 1, 0, 3, 5, 0, 2, 8, 1, 0, 9, 7, 2, 0, 1, 4, 0, 6, 2, 0, 3, 1, 5, 0, 7];

        foreach ($pattern as $index => $caseIndex) {
            $patient = $patients[($index * 3) % count($patients)];
            $seenAt = now()->subDays(80 - (int) round($index * 2.4))->setTime(9 + $index % 7, ($index * 13) % 60);
            $consultation = $this->visit($patient, self::CASES[$caseIndex], $seenAt);

            $this->finish($consultation, self::CASES[$caseIndex], $seenAt, released: $index % 3 !== 0);
        }

        $portalVisit = $this->visit($patients[0], self::CASES[1], now()->subDays(24)->setTime(10, 20));
        $this->finish($portalVisit, self::CASES[1], now()->subDays(24)->setTime(10, 20), released: true);
    }

    /**
     * @param  array{complaint: string, symptoms: array<string, int>, absent: list<string>, vitals: array<string, int|float>, disease: string, diagnosis: string, test: array{0: string, 1: string}|null, advice: string}  $case
     */
    private function visit(Patient $patient, array $case, Carbon|CarbonImmutable $seenAt, bool $withTest = true): Consultation
    {
        $staff = User::query()->where('facility_id', $patient->facility_id)->orderByDesc('can_sign_off')->firstOrFail();

        $consultation = Consultation::create([
            'patient_id' => $patient->id,
            'facility_id' => $patient->facility_id,
            'staff_id' => $staff->id,
            'chief_complaint' => $case['complaint'],
            'status' => ConsultationStatus::Draft,
            'created_at' => $seenAt,
        ]);

        $symptomIds = Symptom::query()->pluck('id', 'code');
        $findings = [];

        foreach ($case['symptoms'] as $code => $days) {
            $findings[] = ['symptom_id' => $symptomIds[$code], 'presence' => 'present', 'duration_days' => $days, 'severity' => 'moderate'];
        }

        foreach ($case['absent'] as $code) {
            $findings[] = ['symptom_id' => $symptomIds[$code], 'presence' => 'absent'];
        }

        $this->recorder->syncSymptoms($consultation, $findings);
        $this->recorder->recordVitals($consultation, $staff, [...$case['vitals'], 'recorded_at' => $seenAt]);

        if ($case['disease'] === 'hypertension') {
            $this->recorder->recordVitals($consultation, $staff, ['systolic_bp' => 154, 'diastolic_bp' => 96, 'recorded_at' => $seenAt->copy()->addMinutes(15)]);
        }

        if ($withTest && $case['test'] !== null) {
            $this->recorder->recordInvestigation($consultation, $staff, [
                'investigation_id' => Investigation::query()->where('code', $case['test'][0])->value('id'),
                'status' => 'resulted',
                'result' => $case['test'][1],
                'recorded_at' => $seenAt->copy()->addHour(),
            ]);
        }

        return $consultation->refresh();
    }

    /**
     * @param  array{complaint: string, symptoms: array<string, int>, absent: list<string>, vitals: array<string, int|float>, disease: string, diagnosis: string, test: array{0: string, 1: string}|null, advice: string}  $case
     */
    private function finish(Consultation $consultation, array $case, Carbon|CarbonImmutable $seenAt, bool $released): void
    {
        $doneAt = $seenAt->copy()->addHours(2);

        $consultation->clinicalDiagnoses()->create([
            'disease_id' => Disease::query()->where('code', $case['disease'])->value('id'),
            'diagnosis_text' => $case['diagnosis'],
            'review_decision' => ReviewDecision::Manual,
            'reasoning' => 'Synthetic demonstration record based on recorded findings and results.',
            'management_plan' => 'Synthetic demonstration plan. Managed according to local protocol.',
            'approved_advice' => $case['advice'],
            'reviewed_by' => $consultation->staff_id,
            'reviewed_at' => $doneAt,
            'released_at' => $released ? $doneAt : null,
            'released_by' => $released ? $consultation->staff_id : null,
        ]);

        $consultation->update(['status' => ConsultationStatus::Completed, 'completed_at' => $doneAt]);
    }

    private function seedUrgentVisit(Patient $patient, ClinicalPictureService $pictures): void
    {
        $consultation = $this->visit($patient, [
            'complaint' => 'Severe chest pain and breathlessness since this morning',
            'symptoms' => ['chest_pain' => 0, 'breathlessness' => 0, 'sweating' => 0],
            'absent' => ['fever', 'cough'],
            'vitals' => ['temperature_c' => 36.9, 'systolic_bp' => 164, 'diastolic_bp' => 102, 'pulse' => 112, 'respiratory_rate' => 24, 'spo2' => 93],
            'disease' => 'other', 'diagnosis' => '', 'test' => null, 'advice' => '',
        ], now()->subHours(1));

        $consultation->symptoms()
            ->whereRelation('symptom', 'code', 'chest_pain')
            ->update(['severity' => 'severe']);

        // The AI step is recorded as unavailable: alerts must stand on their own.
        $this->storeAssessment($consultation->refresh(), $pictures, [
            'status' => 'failed',
            'failure_code' => 'not_configured',
        ]);
    }

    private function seedAwaitingReview(Patient $patient): void
    {
        $consultation = $this->visit($patient, self::CASES[6], now()->subHours(5));

        $consultation->clinicalDiagnoses()->create([
            'disease_id' => Disease::query()->where('code', 'pneumonia')->value('id'),
            'diagnosis_text' => 'Community-acquired pneumonia',
            'review_decision' => ReviewDecision::Manual,
            'management_plan' => 'Synthetic demonstration plan. Managed according to local protocol.',
            'approved_advice' => self::CASES[6]['advice'],
            'reviewed_by' => $consultation->staff_id,
            'reviewed_at' => now()->subHours(4),
        ]);
        $consultation->update(['status' => ConsultationStatus::AwaitingReview]);
    }

    /**
     * An open consultation with a hand-written assessment, flagged as a fixture
     * everywhere it appears. No model produced it.
     */
    private function seedShowcase(Patient $patient, ClinicalPictureService $pictures): void
    {
        $consultation = $this->visit($patient, self::CASES[0], now()->subMinutes(40), withTest: false);
        $consultation->update(['history' => 'Symptoms began three days ago. Sleeps without a treated net. No recent travel.']);

        $chunks = KnowledgeChunk::query()
            ->whereRelation('document', 'title', 'Demo reference: Fever and suspected malaria')
            ->with('document')
            ->orderBy('position')
            ->get();
        $testing = $chunks->firstWhere('section', 'Testing') ?? $chunks->firstOrFail();

        $assessment = $this->storeAssessment($consultation, $pictures, [
            'status' => 'completed',
            'structured_output' => $this->showcaseOutput($testing->sourceId()),
            'context_references' => $chunks->map(fn (KnowledgeChunk $chunk): array => [
                'source_id' => $chunk->sourceId(),
                'document_id' => $chunk->knowledge_document_id,
                'title' => $chunk->document->title,
                'section' => $chunk->section,
                'source_version' => $chunk->document->source_version,
                'source_url' => $chunk->document->source_url,
                'excerpt' => $chunk->content,
            ])->all(),
        ]);

        $conversation = AiConversation::create([
            'consultation_id' => $consultation->id,
            'created_by' => $consultation->staff_id,
            'status' => 'active',
        ]);
        $conversation->messages()->createMany([
            ['author_id' => $consultation->staff_id, 'assessment_id' => $assessment->id, 'role' => MessageRole::User, 'content' => 'What should I consider for this febrile patient, and what is still missing?'],
            ['assessment_id' => $assessment->id, 'role' => MessageRole::Assistant, 'content' => "Febrile illness with headache and chills. Malaria is one possibility, and a test result is still needed.\n\nFollow-up questions:\n- Has the patient vomited or been unable to drink?\n- Has a malaria test been done during this illness?"],
        ]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function storeAssessment(Consultation $consultation, ClinicalPictureService $pictures, array $attributes): AiAssessment
    {
        $picture = $pictures->for($consultation);

        return $consultation->assessments()->create([
            'requested_by' => $consultation->staff_id,
            'model' => 'demo-fixture',
            'prompt_version' => 'demo-fixture',
            'urgency' => Urgency::highest($picture->urgency),
            'safety_alerts' => $picture->alerts->map(fn (SafetyAlert $alert): array => $alert->toArray())->all(),
            'rule_references' => $picture->evaluations->map(fn (RuleEvaluation $evaluation): array => $evaluation->reference())->all(),
            'is_demo_fixture' => true,
            ...$attributes,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function showcaseOutput(string $sourceId): array
    {
        return [
            'assessment_status' => 'needs_information',
            'summary' => 'Febrile illness with headache and chills. Malaria is one possibility, and a test result is still needed.',
            'urgency' => 'prompt_review',
            'red_flags' => [],
            'follow_up_questions' => ['Has the patient vomited or been unable to drink?', 'Has a malaria test been done during this illness?'],
            'differential_diagnoses' => [
                ['condition' => 'Malaria', 'reasoning' => 'Fever, headache and chills are compatible, but they overlap with other infections.', 'supporting_findings' => ['Fever for 3 days', 'Headache', 'Chills', 'Temperature 38.9 °C'], 'contradictory_findings' => [], 'missing_evidence' => ['Malaria test result'], 'source_ids' => [$sourceId]],
                ['condition' => 'Typhoid fever', 'reasoning' => 'Fever and headache fit, although the duration is short and no abdominal symptoms are recorded.', 'supporting_findings' => ['Fever', 'Headache'], 'contradictory_findings' => ['Fever for only 3 days'], 'missing_evidence' => ['Abdominal symptoms', 'Blood culture'], 'source_ids' => []],
            ],
            'recommended_investigations' => [
                ['name' => 'Malaria rapid diagnostic test', 'rationale' => 'Needed before malaria can be supported or excluded.'],
                ['name' => 'Full blood count', 'rationale' => 'Helps to assess other causes of fever.'],
            ],
            'management_considerations' => [['text' => 'Test before treatment decisions where testing is available.', 'source_ids' => [$sourceId]]],
            'referral_advice' => null,
            'limitations' => ['Symptoms alone cannot confirm the diagnosis.', 'Vomiting and ability to drink are not recorded.'],
            'source_ids' => [$sourceId],
        ];
    }
}
