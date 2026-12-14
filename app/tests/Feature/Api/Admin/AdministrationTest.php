<?php

namespace Tests\Feature\Api\Admin;

use App\Models\ClinicalDiagnosis;
use App\Models\Consultation;
use App\Models\Disease;
use App\Models\HealthFacility;
use App\Models\Patient;
use App\Models\Symptom;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class AdministrationTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_new_account_gets_a_one_time_temporary_password(): void
    {
        $facility = HealthFacility::factory()->create();

        $password = $this->actingAs(User::factory()->administrator()->create())->postJson('/api/admin/users', [
            'name' => 'New Nurse', 'email' => 'new@example.test', 'role' => 'healthcare_staff', 'facility_id' => $facility->id, 'can_sign_off' => false, 'active' => true,
        ])->assertCreated()->json('temporary_password');

        $this->assertSame(14, strlen($password));
        $this->assertDatabaseHas('users', ['email' => 'new@example.test', 'password_change_required' => true]);
        $this->assertDatabaseMissing('users', ['password' => $password]);
    }

    public function test_staff_account_needs_a_facility(): void
    {
        $this->actingAs(User::factory()->administrator()->create())->postJson('/api/admin/users', [
            'name' => 'New Nurse', 'email' => 'new@example.test', 'role' => 'healthcare_staff', 'can_sign_off' => false, 'active' => true,
        ])->assertUnprocessable()->assertJsonValidationErrors(['facility_id' => 'Choose the facility this person works in. Only the super administrator works without one.']);
    }

    public function test_administrator_cannot_lock_themselves_out(): void
    {
        $admin = User::factory()->administrator()->create();

        $this->actingAs($admin)->deleteJson("/api/admin/users/{$admin->id}")->assertUnprocessable();

        $this->assertTrue($admin->refresh()->active);
    }

    public function test_deleting_an_account_only_deactivates_it(): void
    {
        $user = User::factory()->create();

        $this->actingAs(User::factory()->administrator()->create())->deleteJson("/api/admin/users/{$user->id}")->assertOk();

        $this->assertModelExists($user);
        $this->assertFalse($user->refresh()->active);
    }

    public function test_disease_is_saved_with_its_symptoms(): void
    {
        $symptom = Symptom::factory()->create();
        $payload = ['code' => 'measles', 'name' => 'Measles', 'active' => true, 'symptoms' => [['symptom_id' => $symptom->id, 'relationship' => 'common']]];

        $id = $this->actingAs(User::factory()->administrator()->create())->postJson('/api/admin/diseases', $payload)->assertCreated()->json('data.id');

        $this->assertDatabaseHas('disease_symptoms', ['disease_id' => $id, 'symptom_id' => $symptom->id, 'relationship' => 'common']);
        $this->putJson("/api/admin/diseases/{$id}", $payload)->assertUnprocessable()->assertJsonValidationErrors('code');
    }

    public function test_report_counts_only_current_decisions_and_names_nobody(): void
    {
        $disease = Disease::factory()->create(['name' => 'Malaria']);
        $patient = Patient::factory()->create(['name' => 'Private Person']);
        $consultation = Consultation::factory()->completed()->for($patient)->create();
        ClinicalDiagnosis::factory()->for($consultation)->create();
        ClinicalDiagnosis::factory()->for($consultation)->create(['disease_id' => $disease->id]);

        $this->actingAs(User::factory()->administrator()->create())->getJson('/api/admin/reports')
            ->assertOk()
            ->assertJsonPath('data.diseases', [['label' => 'Malaria', 'value' => 1]])
            ->assertJsonPath('data.totals.completed', 1)
            ->assertDontSee('Private Person');
    }

    public function test_seeded_demo_data_is_complete_and_repeatable(): void
    {
        $this->seed();
        $consultations = Consultation::query()->count();
        $this->seed();

        $this->assertSame($consultations, Consultation::query()->count());
        $this->assertDatabaseHas('consultations', ['status' => 'completed']);
        $this->assertDatabaseMissing('diagnosis_rules', ['status' => 'active']);
        $this->assertDatabaseMissing('ai_assessments', ['is_demo_fixture' => false]);
    }
}
