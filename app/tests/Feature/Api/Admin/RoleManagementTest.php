<?php

namespace Tests\Feature\Api\Admin;

use App\Models\HealthFacility;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class RoleManagementTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_an_administrator_creates_a_nurse_role_and_what_it_needs_is_added(): void
    {
        $response = $this->actingAs(User::factory()->administrator()->create())->postJson('/api/admin/roles', [
            'name' => 'Nurse',
            'description' => 'Records visits.',
            'facility_id' => null,
            'permissions' => ['consultations.manage'],
        ])->assertCreated();

        $nurse = Role::query()->where('name', 'Nurse')->firstOrFail();
        $this->assertSame('Records visits.', $nurse->description);
        $this->assertNull($nurse->facility_id);
        $this->assertFalse($nurse->is_system);
        $this->assertEqualsCanonicalizing(['patients.manage', 'consultations.manage'], $nurse->permissions()->pluck('permission')->all());
        $this->assertContains($nurse->slug, $response->json('data.roles.*.value'));
        $this->assertDatabaseHas('audit_logs', ['action' => 'role.created']);
    }

    public function test_people_in_a_custom_role_get_exactly_its_permissions(): void
    {
        $facility = HealthFacility::factory()->create();
        $clinician = $this->role('Clinician', ['patients.manage', 'consultations.manage', 'consultations.sign_off']);
        $verified = User::factory()->clinician()->create(['role' => $clinician->slug, 'facility_id' => $facility->id]);
        $unverified = User::factory()->create(['role' => $clinician->slug, 'facility_id' => $facility->id]);
        $nurse = User::factory()->create(['role' => $this->role('Nurse', ['patients.manage', 'consultations.manage'])->slug, 'facility_id' => $facility->id]);

        $this->assertTrue($verified->canSignOffConsultations());
        $this->assertFalse($unverified->canSignOffConsultations());
        $this->assertFalse($nurse->canSignOffConsultations());
        $this->actingAs($nurse)->get('/patients')->assertOk();
        $this->actingAs($nurse)->get('/admin/users')->assertForbidden();
        $this->actingAs($nurse)->get('/content/rules')->assertForbidden();
        $this->actingAs($unverified)->getJson('/api/me')->assertJsonPath('data.permissions', ['patients.manage', 'consultations.manage']);
    }

    public function test_a_facility_administrator_creates_roles_only_for_their_facility_and_its_scope(): void
    {
        $own = HealthFacility::factory()->create();
        $other = HealthFacility::factory()->create();
        $manager = User::factory()->facilityAdministrator()->create(['facility_id' => $own->id]);

        $this->actingAs($manager)->postJson('/api/admin/roles', ['name' => 'Nurse', 'facility_id' => $other->id, 'permissions' => ['patients.manage']])->assertCreated();
        $this->assertSame($own->id, Role::query()->where('name', 'Nurse')->value('facility_id'));

        $this->postJson('/api/admin/roles', ['name' => 'Editor', 'permissions' => ['clinical_content.manage']])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('permissions.0');
        $this->postJson('/api/admin/roles', ['name' => 'Nurse', 'permissions' => []])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name' => 'Another role here already has this name.']);
    }

    public function test_templates_are_offered_only_when_every_permission_can_be_granted(): void
    {
        $admin = User::factory()->administrator()->create();
        $manager = User::factory()->facilityAdministrator()->create();

        $this->assertContains('Content reviewer', $this->actingAs($admin)->getJson('/api/admin/roles')->json('data.templates.*.name'));

        $templates = $this->actingAs($manager)->getJson('/api/admin/roles')->assertOk()->json('data.templates.*.name');
        $this->assertContains('Nurse', $templates);
        $this->assertContains('Clinician', $templates);
        $this->assertNotContains('Content reviewer', $templates);
    }

    public function test_facility_administrators_see_but_cannot_change_built_in_roles_or_other_facilities_roles(): void
    {
        $own = HealthFacility::factory()->create();
        $other = HealthFacility::factory()->create();
        $manager = User::factory()->facilityAdministrator()->create(['facility_id' => $own->id]);
        $foreign = $this->role('Midwife', ['patients.manage'], $other->id);

        $roles = collect($this->actingAs($manager)->getJson('/api/admin/roles')->json('data.roles'))->keyBy('value');

        $this->assertFalse($roles['healthcare_staff']['editable']);
        $this->assertFalse($roles->has($foreign->slug));
        $this->assertFalse($roles->has('administrator'));
        $this->putJson('/api/admin/roles/healthcare_staff', ['name' => 'Staff', 'permissions' => []])->assertForbidden();
        $this->putJson("/api/admin/roles/{$foreign->slug}", ['name' => 'Midwife', 'permissions' => []])->assertForbidden();
    }

    public function test_built_in_roles_and_roles_in_use_cannot_be_deleted(): void
    {
        $this->actingAs(User::factory()->administrator()->create());
        $used = $this->role('Nurse', ['patients.manage']);
        User::factory()->create(['role' => $used->slug]);
        $unused = $this->role('Porter', []);

        $this->deleteJson('/api/admin/roles/healthcare_staff')->assertForbidden();
        $this->deleteJson("/api/admin/roles/{$used->slug}")->assertUnprocessable();
        $this->deleteJson("/api/admin/roles/{$unused->slug}")->assertOk();

        $this->assertModelMissing($unused);
        $this->assertDatabaseMissing('role_permissions', ['role' => $unused->slug]);
    }

    public function test_facility_administrators_give_shared_and_own_roles_but_not_other_facilities_roles(): void
    {
        $own = HealthFacility::factory()->create();
        $other = HealthFacility::factory()->create();
        $manager = User::factory()->facilityAdministrator()->create(['facility_id' => $own->id]);
        $shared = $this->role('Nurse', ['patients.manage', 'consultations.manage']);
        $local = $this->role('Clinic nurse', ['patients.manage'], $own->id);
        $foreign = $this->role('Midwife', ['patients.manage'], $other->id);

        $this->actingAs($manager)->get('/admin/users')->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->where('options.roles', fn ($roles): bool => collect($roles)->pluck('value')->diff(['healthcare_staff', $shared->slug, $local->slug])->isEmpty()
                && collect($roles)->firstWhere('value', $shared->slug)['permissions'] === ['patients.manage', 'consultations.manage']));

        foreach ([$shared, $local] as $index => $role) {
            $this->postJson('/api/admin/users', $this->person("ok{$index}@example.test", $role->slug, $own->id))->assertCreated();
        }

        $this->postJson('/api/admin/users', $this->person('no1@example.test', $foreign->slug, $own->id))->assertForbidden();
        $this->postJson('/api/admin/users', $this->person('no2@example.test', 'facility_administrator', $own->id))->assertForbidden();
        $this->postJson('/api/admin/users', $this->person('no3@example.test', $shared->slug, $other->id))->assertForbidden();
    }

    /**
     * @param  list<string>  $permissions
     */
    private function role(string $name, array $permissions, ?int $facilityId = null): Role
    {
        $role = Role::query()->create(['slug' => strtolower(str_replace(' ', '_', $name)).'_test', 'name' => $name, 'facility_id' => $facilityId, 'is_system' => false]);

        foreach ($permissions as $permission) {
            $role->permissions()->create(['permission' => $permission]);
        }

        return $role;
    }

    /**
     * @return array<string, mixed>
     */
    private function person(string $email, string $role, int $facilityId): array
    {
        return ['name' => 'Test Person', 'email' => $email, 'role' => $role, 'facility_id' => $facilityId, 'can_sign_off' => false, 'active' => true];
    }
}
