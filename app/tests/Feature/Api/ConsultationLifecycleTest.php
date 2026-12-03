<?php

namespace Tests\Feature\Api;

use App\Enums\ConsultationStatus;
use App\Models\AiAssessment;
use App\Models\ClinicalDiagnosis;
use App\Models\Consultation;
use App\Models\Investigation;
use App\Models\Patient;
use App\Models\Symptom;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ConsultationLifecycleTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_opening_a_consultation_saves_findings_and_shows_urgent_alerts_without_ai(): void
    {
        $fake = $this->fakeAI();
        $user = User::factory()->create();
        $patient = Patient::factory()->create(['facility_id' => $user->facility_id]);
        $chestPain = Symptom::factory()->create(['code' => 'chest_pain', 'name' => 'Chest pain']);
        $fever = Symptom::factory()->create(['code' => 'fever']);

        $id = $this->actingAs($user)->postJson("/api/patients/{$patient->id}/consultations", [
            'chief_complaint' => 'Chest pain',
            'symptoms' => [
                ['symptom_id' => $chestPain->id, 'presence' => 'present', 'severity' => 'severe', 'duration_days' => 1],
                ['symptom_id' => $fever->id, 'presence' => 'unknown', 'severity' => 'mild'],
            ],
            'vitals' => ['temperature_c' => 37.2, 'pulse' => null],
        ])->assertCreated()->json('data.id');

        $this->assertDatabaseHas('consultation_symptoms', ['symptom_id' => $chestPain->id, 'presence' => 'present', 'severity' => 'severe', 'duration' => '1 day']);
        $this->assertDatabaseHas('consultation_symptoms', ['symptom_id' => $fever->id, 'presence' => 'unknown', 'severity' => null]);
        $this->assertDatabaseHas('vital_signs', ['consultation_id' => $id, 'pulse' => null]);

        $this->getJson("/api/consultations/{$id}")
            ->assertOk()
            ->assertJsonPath('data.status', 'in_progress')
            ->assertJsonPath('data.picture.urgency', 'emergency_review')
            ->assertJsonPath('data.picture.alerts.0.code', 'severe_chest_pain');
        $this->assertSame([], $fake->requests);
    }

    /**
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function invalidVitals(): array
    {
        return [
            'nothing recorded' => [[], 'temperature_c'],
            'implausible temperature' => [['temperature_c' => 80], 'temperature_c'],
            'diastolic above systolic' => [['systolic_bp' => 90, 'diastolic_bp' => 120], 'diastolic_bp'],
            'systolic alone' => [['systolic_bp' => 120], 'diastolic_bp'],
            'saturation above 100' => [['spo2' => 101], 'spo2'],
            'future reading' => [['pulse' => 80, 'recorded_at' => '2999-01-01'], 'recorded_at'],
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    #[DataProvider('invalidVitals')]
    public function test_implausible_vitals_are_rejected(array $payload, string $field): void
    {
        [$user, $consultation] = $this->openConsultation();

        $this->actingAs($user)->postJson("/api/consultations/{$consultation->id}/vitals", $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors($field);

        $this->assertDatabaseEmpty('vital_signs');
    }

    public function test_investigation_moves_from_requested_to_resulted_and_reaches_the_rules(): void
    {
        [$user, $consultation] = $this->openConsultation();
        $glucose = Investigation::factory()->create(['code' => 'random_glucose']);

        $recordId = $this->actingAs($user)->postJson("/api/consultations/{$consultation->id}/investigations", [
            'investigation_id' => $glucose->id, 'status' => 'requested',
        ])->assertOk()->assertJsonPath('data.picture.alerts', [])->json('data.investigations.0.id');

        $this->patchJson("/api/consultations/{$consultation->id}/investigations/{$recordId}", ['status' => 'resulted', 'result' => '24.6', 'unit' => 'mmol/L'])
            ->assertOk()
            ->assertJsonPath('data.investigations.0.result', '24.6')
            ->assertJsonPath('data.picture.alerts.0.code', 'critical_glucose');
    }

    public function test_result_is_required_before_a_test_is_marked_resulted(): void
    {
        [$user, $consultation] = $this->openConsultation();

        $this->actingAs($user)->postJson("/api/consultations/{$consultation->id}/investigations", [
            'investigation_id' => Investigation::factory()->create()->id, 'status' => 'resulted',
        ])->assertUnprocessable()->assertJsonValidationErrors(['result' => 'Enter the result before marking this test as resulted.']);
    }

    public function test_clinician_signs_off_completes_and_releases(): void
    {
        [$user, $consultation] = $this->openConsultation(clinician: true);
        $assessment = AiAssessment::factory()->create(['consultation_id' => $consultation->id]);

        $this->actingAs($user)->postJson("/api/consultations/{$consultation->id}/clinical-diagnoses", [
            'diagnosis_text' => 'Malaria', 'review_decision' => 'edited', 'ai_assessment_id' => $assessment->id, 'approved_advice' => 'Rest and return if worse.',
        ])->assertOk()->assertJsonPath('data.status', 'awaiting_review')->assertJsonPath('data.diagnosis.review_decision', 'edited');

        $this->postJson("/api/consultations/{$consultation->id}/complete")->assertOk()->assertJsonPath('data.status', 'completed');
        $this->postJson("/api/consultations/{$consultation->id}/release")->assertOk();

        $this->assertNotNull(ClinicalDiagnosis::query()->sole()->released_at);
        $this->assertDatabaseHas('audit_logs', ['action' => 'consultation.released', 'actor_id' => $user->id]);
    }

    public function test_staff_without_sign_off_cannot_finalize_or_release(): void
    {
        [$user, $consultation] = $this->openConsultation();
        $this->actingAs($user);

        $this->postJson("/api/consultations/{$consultation->id}/clinical-diagnoses", ['diagnosis_text' => 'Malaria', 'review_decision' => 'manual'])->assertForbidden();
        $this->postJson("/api/consultations/{$consultation->id}/complete")->assertForbidden();
        $this->postJson("/api/consultations/{$consultation->id}/release")->assertForbidden();

        $this->assertSame(ConsultationStatus::InProgress, $consultation->refresh()->status);
        $this->assertDatabaseEmpty('clinical_diagnoses');
    }

    public function test_completion_needs_a_recorded_decision(): void
    {
        [$user, $consultation] = $this->openConsultation(clinician: true);

        $this->actingAs($user)->postJson("/api/consultations/{$consultation->id}/complete")
            ->assertUnprocessable()
            ->assertJsonValidationErrors('consultation');
    }

    public function test_status_cannot_be_set_to_completed_directly(): void
    {
        [$user, $consultation] = $this->openConsultation(clinician: true);

        $this->actingAs($user)->patchJson("/api/consultations/{$consultation->id}", ['status' => 'completed'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('status');
    }

    public function test_release_needs_approved_advice(): void
    {
        [$user, $consultation] = $this->openConsultation(clinician: true);
        $consultation->update(['status' => ConsultationStatus::Completed]);
        ClinicalDiagnosis::factory()->for($consultation)->create(['approved_advice' => null]);

        $this->actingAs($user)->postJson("/api/consultations/{$consultation->id}/release")
            ->assertUnprocessable()
            ->assertJsonValidationErrors('approved_advice');
    }

    /**
     * @return array<string, array{string, string, array<string, mixed>}>
     */
    public static function writes(): array
    {
        return [
            'notes' => ['patch', '', ['history' => 'late edit']],
            'vitals' => ['post', '/vitals', ['pulse' => 80]],
            'symptoms' => ['put', '/symptoms', ['symptoms' => []]],
            'message' => ['post', '/messages', ['content' => 'late question']],
            'assessment' => ['post', '/assessments', []],
            'decision' => ['post', '/clinical-diagnoses', ['diagnosis_text' => 'x', 'review_decision' => 'manual']],
            'completion' => ['post', '/complete', []],
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    #[DataProvider('writes')]
    public function test_completed_consultation_is_read_only(string $method, string $suffix, array $payload): void
    {
        [$user, $consultation] = $this->openConsultation(clinician: true);
        $consultation->update(['status' => ConsultationStatus::Completed]);

        $this->actingAs($user)->json($method, "/api/consultations/{$consultation->id}{$suffix}", $payload, ['Idempotency-Key' => 'late-write-1'])
            ->assertForbidden()
            ->assertJsonPath('message', 'This consultation is completed and read-only. Use an amendment instead.');
    }

    public function test_amendment_keeps_the_original_and_withdraws_it_until_released_again(): void
    {
        [$user, $consultation] = $this->openConsultation(clinician: true);
        $owner = User::factory()->patient()->create();
        $consultation->patient->update(['user_id' => $owner->id]);
        $consultation->update(['status' => ConsultationStatus::Completed]);
        $original = ClinicalDiagnosis::factory()->for($consultation)->released()->create();

        $this->actingAs($user)->postJson("/api/consultations/{$consultation->id}/amendments", [
            'diagnosis_text' => 'Typhoid fever', 'review_decision' => 'manual', 'approved_advice' => 'Updated advice.', 'amendment_reason' => 'Culture result received',
        ])->assertOk()->assertJsonPath('data.diagnosis.amends_id', $original->id)->assertJsonPath('data.previous_diagnoses.0.id', $original->id);

        $this->actingAs($owner)->getJson("/api/patient/consultations/{$consultation->id}")->assertNotFound();

        $this->actingAs($user)->postJson("/api/consultations/{$consultation->id}/release")->assertOk();
        $this->actingAs($owner)->getJson("/api/patient/consultations/{$consultation->id}")->assertOk()->assertJsonPath('data.approved_advice', 'Updated advice.');
    }

    public function test_amendment_needs_a_reason(): void
    {
        [$user, $consultation] = $this->openConsultation(clinician: true);
        $consultation->update(['status' => ConsultationStatus::Completed]);
        ClinicalDiagnosis::factory()->for($consultation)->create();

        $this->actingAs($user)->postJson("/api/consultations/{$consultation->id}/amendments", ['diagnosis_text' => 'x', 'review_decision' => 'manual'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('amendment_reason');
        $this->assertDatabaseCount('clinical_diagnoses', 1);
    }

    /**
     * @return array{User, Consultation}
     */
    private function openConsultation(bool $clinician = false): array
    {
        $user = User::factory()->create(['can_sign_off' => $clinician]);

        return [$user, Consultation::factory()->for(Patient::factory()->create(['facility_id' => $user->facility_id]))->create()];
    }
}
