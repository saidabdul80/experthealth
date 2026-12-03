<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Inertia\Testing\AssertableInertia;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PageControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    /**
     * @return array<string, array{string, string, list<string>}>
     */
    public static function pages(): array
    {
        $staff = ['clinician', 'nurse'];
        $reviewers = ['clinician', 'administrator'];
        $administrators = ['administrator'];

        return [
            'account' => ['/account', 'Account', ['clinician', 'nurse', 'administrator', 'patient']],
            'patients' => ['/patients', 'patients/Index', $staff],
            'patient' => ['/patients/5', 'patients/Show', $staff],
            'new consultation' => ['/patients/5/consultations/new', 'consultations/Create', $staff],
            'consultations' => ['/consultations', 'consultations/Index', $staff],
            'workspace' => ['/consultations/5', 'consultations/Workspace', $staff],
            'review' => ['/consultations/5/review', 'consultations/Review', $staff],
            'summary' => ['/consultations/5/summary', 'consultations/Summary', $staff],
            'rules' => ['/content/rules', 'content/Rules', $reviewers],
            'rule' => ['/content/rules/5', 'content/RuleEditor', $reviewers],
            'new rule' => ['/content/rules/new', 'content/RuleEditor', $administrators],
            'knowledge' => ['/content/knowledge', 'content/Knowledge', $reviewers],
            'document' => ['/content/knowledge/5', 'content/KnowledgeDocument', $reviewers],
            'users' => ['/admin/users', 'admin/Users', $administrators],
            'facilities' => ['/admin/facilities', 'admin/Facilities', $administrators],
            'catalogue' => ['/admin/catalogue', 'admin/Catalogue', $administrators],
            'reports' => ['/admin/reports', 'admin/Reports', $administrators],
            'audit logs' => ['/admin/audit-logs', 'admin/AuditLogs', $administrators],
            'portal visit' => ['/my-health/visits/5', 'portal/Visit', ['patient']],
        ];
    }

    /**
     * @param  list<string>  $allowed
     */
    #[DataProvider('pages')]
    public function test_pages_open_only_for_their_roles(string $path, string $component, array $allowed): void
    {
        foreach ($this->usersByRole() as $role => $user) {
            $response = $this->actingAs($user)->get($path);

            if (! in_array($role, $allowed, true)) {
                $response->assertForbidden();

                continue;
            }

            $response->assertOk()->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->component($component));
        }
    }

    /**
     * @param  list<string>  $allowed
     */
    #[DataProvider('pages')]
    public function test_guests_are_sent_to_the_login_page(string $path, string $component, array $allowed): void
    {
        $this->get($path)->assertRedirect('/login');
    }

    public function test_the_dashboard_depends_on_the_role(): void
    {
        $expected = ['clinician' => 'staff/Dashboard', 'nurse' => 'staff/Dashboard', 'administrator' => 'admin/Dashboard', 'patient' => 'portal/Home'];

        foreach ($this->usersByRole() as $role => $user) {
            $this->actingAs($user)->get('/dashboard')->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
                ->component($expected[$role])
                ->where('auth.user.id', $user->id)
                ->missing('auth.user.password')
                ->missing('auth.user.remember_token'));
        }
    }

    public function test_the_login_page_is_for_guests(): void
    {
        $this->get('/login')->assertOk()->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->component('Login')->where('auth.user', null));
        $this->actingAs(User::factory()->clinician()->create())->get('/login')->assertRedirect('/dashboard');
    }

    public function test_a_temporary_password_leads_to_the_account_page(): void
    {
        $user = User::factory()->clinician()->withTemporaryPassword()->create();

        $this->actingAs($user)->get('/patients')->assertRedirect('/account');
        $this->actingAs($user)->get('/account')->assertOk();
    }

    /**
     * Record identifiers are passed through unresolved, so a page never leaks
     * whether a record exists.
     */
    public function test_pages_carry_only_the_identifier(): void
    {
        $this->actingAs(User::factory()->clinician()->create())
            ->get('/consultations/987')
            ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
                ->component('consultations/Workspace')
                ->where('consultationId', 987)
                ->missing('consultation'));
    }

    /**
     * @return array<string, User>
     */
    private function usersByRole(): array
    {
        return [
            'clinician' => User::factory()->clinician()->create(),
            'nurse' => User::factory()->create(),
            'administrator' => User::factory()->administrator()->create(),
            'patient' => User::factory()->patient()->create(),
        ];
    }
}
