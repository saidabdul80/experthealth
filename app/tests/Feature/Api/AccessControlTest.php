<?php

namespace Tests\Feature\Api;

use App\Models\AiAssessment;
use App\Models\ClinicalDiagnosis;
use App\Models\Consultation;
use App\Models\ConsultationInvestigation;
use App\Models\Patient;
use App\Models\PatientMedicalHistory;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AccessControlTest extends TestCase
{
    use LazilyRefreshDatabase;

    /**
     * @return array<string, array{string, string, array<string, mixed>}>
     */
    public static function clinicalEndpoints(): array
    {
        return [
            'read patient' => ['get', '/api/patients/{patient}', []],
            'update patient' => ['put', '/api/patients/{patient}', ['name' => 'Changed', 'date_of_birth' => '1990-01-01', 'sex' => 'male']],
            'delete patient' => ['delete', '/api/patients/{patient}', []],
            'list medical history' => ['get', '/api/patients/{patient}/medical-histories', []],
            'add medical history' => ['post', '/api/patients/{patient}/medical-histories', ['type' => 'other', 'description' => 'x']],
            'create portal account' => ['post', '/api/patients/{patient}/portal-account', ['email' => 'new@example.test']],
            'list consultations' => ['get', '/api/patients/{patient}/consultations', []],
            'open consultation' => ['post', '/api/patients/{patient}/consultations', ['chief_complaint' => 'x']],
            'read consultation' => ['get', '/api/consultations/{consultation}', []],
            'update consultation' => ['patch', '/api/consultations/{consultation}', ['history' => 'x']],
            'record vitals' => ['post', '/api/consultations/{consultation}/vitals', ['pulse' => 80]],
            'record symptoms' => ['put', '/api/consultations/{consultation}/symptoms', ['symptoms' => []]],
            'read messages' => ['get', '/api/consultations/{consultation}/messages', []],
            'send message' => ['post', '/api/consultations/{consultation}/messages', ['content' => 'x']],
            'reassess' => ['post', '/api/consultations/{consultation}/assessments', []],
            'sign off' => ['post', '/api/consultations/{consultation}/clinical-diagnoses', ['diagnosis_text' => 'x', 'review_decision' => 'manual']],
            'complete' => ['post', '/api/consultations/{consultation}/complete', []],
            'release' => ['post', '/api/consultations/{consultation}/release', []],
            'amend' => ['post', '/api/consultations/{consultation}/amendments', ['diagnosis_text' => 'x', 'review_decision' => 'manual', 'amendment_reason' => 'Correction']],
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    #[DataProvider('clinicalEndpoints')]
    public function test_clinician_from_another_facility_gets_404(string $method, string $uri, array $payload): void
    {
        $fake = $this->fakeAI();
        $consultation = Consultation::factory()->create();

        $this->actingAs(User::factory()->clinician()->create())
            ->json($method, $this->uri($uri, $consultation), $payload, ['Idempotency-Key' => 'cross-facility-1'])
            ->assertNotFound()
            ->assertExactJson(['message' => 'Not found.']);

        $this->assertModelExists($consultation->patient);
        $this->assertSame([], $fake->requests);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    #[DataProvider('clinicalEndpoints')]
    public function test_administrator_and_patient_get_403_on_clinical_records(string $method, string $uri, array $payload): void
    {
        $consultation = Consultation::factory()->create();

        foreach ([User::factory()->administrator()->create(), User::factory()->patient()->create()] as $user) {
            $this->actingAs($user)->json($method, $this->uri($uri, $consultation), $payload)->assertForbidden();
        }
    }

    /**
     * @return array<string, array{string}>
     */
    public static function adminEndpoints(): array
    {
        return collect(['users', 'facilities', 'diseases', 'symptoms', 'investigations', 'reports', 'audit-logs'])
            ->mapWithKeys(fn (string $path): array => [$path => ["/api/admin/{$path}"]])
            ->all();
    }

    #[DataProvider('adminEndpoints')]
    public function test_staff_and_patients_get_403_on_administration(string $uri): void
    {
        foreach ([User::factory()->clinician()->create(), User::factory()->patient()->create()] as $user) {
            $this->actingAs($user)->getJson($uri)->assertForbidden();
        }

        $this->actingAs(User::factory()->administrator()->create())->getJson($uri)->assertOk();
    }

    public function test_patient_directory_lists_only_the_users_facility(): void
    {
        $user = User::factory()->create();
        $own = Patient::factory()->create(['facility_id' => $user->facility_id]);
        Patient::factory()->create();

        $this->actingAs($user)->getJson('/api/patients')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $own->id);
    }

    public function test_consultation_list_shows_only_the_users_facility(): void
    {
        $user = User::factory()->create();
        Consultation::factory()->create();

        $this->actingAs($user)->getJson('/api/consultations')->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_staff_cannot_register_a_patient_in_another_facility(): void
    {
        $user = User::factory()->create();
        $other = Patient::factory()->create();

        $this->actingAs($user)->postJson('/api/patients', [
            'name' => 'New Patient', 'date_of_birth' => '1990-01-01', 'sex' => 'male', 'facility_id' => $other->facility_id,
        ])->assertCreated();

        $this->assertSame($user->facility_id, Patient::query()->where('name', 'New Patient')->value('facility_id'));
    }

    public function test_nested_records_must_belong_to_their_parent(): void
    {
        $user = User::factory()->create();
        $patient = Patient::factory()->create(['facility_id' => $user->facility_id]);
        $consultation = Consultation::factory()->for($patient)->create();
        $history = PatientMedicalHistory::factory()->create();
        $investigation = ConsultationInvestigation::factory()->create();

        $this->actingAs($user)->deleteJson("/api/patients/{$patient->id}/medical-histories/{$history->id}")->assertNotFound();
        $this->actingAs($user)->patchJson("/api/consultations/{$consultation->id}/investigations/{$investigation->id}", ['status' => 'cancelled'])->assertNotFound();

        $this->assertModelExists($history);
    }

    public function test_sign_off_rejects_an_assessment_from_another_consultation(): void
    {
        $user = User::factory()->clinician()->create();
        $consultation = Consultation::factory()->for(Patient::factory()->create(['facility_id' => $user->facility_id]))->create();
        $foreign = AiAssessment::factory()->create();

        $this->actingAs($user)->postJson("/api/consultations/{$consultation->id}/clinical-diagnoses", [
            'diagnosis_text' => 'Malaria', 'review_decision' => 'accepted', 'ai_assessment_id' => $foreign->id,
        ])->assertUnprocessable()->assertJsonValidationErrors('ai_assessment_id');

        $this->assertDatabaseEmpty('clinical_diagnoses');
    }

    public function test_patient_reads_only_their_own_released_consultations(): void
    {
        $owner = User::factory()->patient()->create();
        $patient = Patient::factory()->create(['user_id' => $owner->id]);
        $released = ClinicalDiagnosis::factory()->released()->create(['consultation_id' => Consultation::factory()->completed()->for($patient)]);
        $unreleased = ClinicalDiagnosis::factory()->create(['consultation_id' => Consultation::factory()->completed()->for($patient)]);
        $someoneElses = ClinicalDiagnosis::factory()->released()->create();

        $this->actingAs($owner)->getJson('/api/patient/consultations')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $released->consultation_id);

        $this->actingAs($owner)->getJson("/api/patient/consultations/{$unreleased->consultation_id}")->assertNotFound();
        $this->actingAs($owner)->getJson("/api/patient/consultations/{$someoneElses->consultation_id}")->assertNotFound();
    }

    public function test_released_summary_hides_internal_clinical_fields(): void
    {
        $owner = User::factory()->patient()->create();
        $diagnosis = ClinicalDiagnosis::factory()->released()->create([
            'consultation_id' => Consultation::factory()->completed()->for(Patient::factory()->create(['user_id' => $owner->id])),
            'reasoning' => 'Internal reasoning',
            'management_plan' => 'Internal plan',
        ]);

        $response = $this->actingAs($owner)->getJson("/api/patient/consultations/{$diagnosis->consultation_id}")->assertOk();

        $this->assertSame(
            ['id', 'date', 'facility', 'chief_complaint', 'diagnosis', 'approved_advice', 'referral', 'clinician', 'released_at'],
            array_keys($response->json('data')),
        );
        $response->assertDontSee('Internal reasoning')->assertDontSee('Internal plan');
    }

    private function uri(string $template, Consultation $consultation): string
    {
        return strtr($template, ['{patient}' => $consultation->patient_id, '{consultation}' => $consultation->id]);
    }
}
