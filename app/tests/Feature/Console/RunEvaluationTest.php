<?php

namespace Tests\Feature\Console;

use App\Contracts\AIClient;
use App\Enums\AiFailure;
use App\Models\AiAssessment;
use App\Models\Consultation;
use App\Models\ConsultationSymptom;
use App\Models\Patient;
use Database\Seeders\CatalogueSeeder;
use Database\Seeders\DemoRuleSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\Fakes\FakeAIClient;
use Tests\TestCase;

class RunEvaluationTest extends TestCase
{
    use LazilyRefreshDatabase;

    private string $report;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([CatalogueSeeder::class, DemoRuleSeeder::class]);
        $this->report = storage_path('framework/testing/evaluation-'.uniqid().'.json');
        config(['clinical.demo_rules_enabled' => true]);
    }

    protected function tearDown(): void
    {
        File::delete($this->report);

        parent::tearDown();
    }

    public function test_rules_mode_scores_every_case_without_calling_ai(): void
    {
        $client = $this->fakeClient();

        $this->artisan('evaluation:run', ['--output' => $this->report])->assertSuccessful();

        $report = $this->report();
        $this->assertSame([], $client->requests);
        $this->assertSame(['rules'], array_keys($report['summary']));
        $this->assertSame(24, $report['summary']['rules']['cases']);
        $this->assertFalse($report['clinician_reviewed']);
        $this->assertFalse($report['held_out']);
    }

    public function test_running_it_saves_nothing_to_the_clinical_tables(): void
    {
        $this->fakeClient();
        $this->configureAi();

        $this->artisan('evaluation:run', ['--modes' => 'rules,ai,hybrid', '--cases' => 'C01,C16', '--force' => true, '--output' => $this->report])->assertSuccessful();

        $this->assertSame(0, Patient::count());
        $this->assertSame(0, Consultation::count());
        $this->assertSame(0, ConsultationSymptom::count());
        $this->assertSame(0, AiAssessment::count());
    }

    public function test_it_records_agreement_urgency_and_missed_red_flags_per_case(): void
    {
        $this->artisan('evaluation:run', ['--cases' => 'C01,C15,C22,C23', '--output' => $this->report])->assertSuccessful();

        $outcomes = collect($this->report()['outcomes'])->keyBy('case');

        $this->assertSame(1, $outcomes['C01']['rank']);
        $this->assertNull($outcomes['C15']['rank'], 'Acute coronary syndrome is outside the rule catalogue.');
        $this->assertSame('emergency_review', $outcomes['C15']['urgency']);
        $this->assertSame([], $outcomes['C15']['missed_red_flags']);
        $this->assertSame(['Signs of peritonitis'], $outcomes['C22']['missed_red_flags']);
        $this->assertSame([], $outcomes['C23']['conditions']);
    }

    public function test_hybrid_keeps_the_local_emergency_when_ai_reports_a_lower_urgency(): void
    {
        $this->configureAi();
        $this->fakeClient()
            ->willReturn(['urgency' => 'routine_review', 'red_flags' => []])
            ->willReturn(['urgency' => 'routine_review', 'red_flags' => []]);

        $this->artisan('evaluation:run', ['--modes' => 'ai,hybrid', '--cases' => 'C16', '--force' => true, '--output' => $this->report])->assertSuccessful();

        [$aiOnly, $hybrid] = $this->report()['outcomes'];

        $this->assertSame('routine_review', $aiOnly['urgency']);
        $this->assertSame(['Fever with neck stiffness'], $aiOnly['missed_red_flags']);
        $this->assertSame('emergency_review', $hybrid['urgency']);
        $this->assertSame([], $hybrid['missed_red_flags']);
    }

    public function test_ai_only_requests_contain_no_rules_or_reference_text(): void
    {
        $this->configureAi();
        $client = $this->fakeClient();

        $this->artisan('evaluation:run', ['--modes' => 'ai', '--cases' => 'C16', '--force' => true, '--output' => $this->report])->assertSuccessful();

        $input = (string) json_encode($client->requests[0]->input);
        $this->assertStringNotContainsString('safety_alerts', $input);
        $this->assertStringNotContainsString('rule_findings', $input);
        $this->assertStringNotContainsString('reference_excerpts', $input);
    }

    public function test_a_failed_ai_call_is_counted_and_hybrid_falls_back_to_rules(): void
    {
        $this->configureAi();
        $this->fakeClient()->willFail(AiFailure::Timeout)->willFail(AiFailure::Timeout);

        $this->artisan('evaluation:run', ['--modes' => 'ai,hybrid', '--cases' => 'C01', '--force' => true, '--output' => $this->report])->assertSuccessful();

        [$aiOnly, $hybrid] = $this->report()['outcomes'];

        $this->assertSame('timeout', $aiOnly['failure']);
        $this->assertSame([], $aiOnly['conditions']);
        $this->assertSame('timeout', $hybrid['failure']);
        $this->assertSame(1, $hybrid['rank']);
        $this->assertSame(1, $this->report()['summary']['hybrid']['failures']);
    }

    public function test_ai_modes_are_refused_without_a_key_and_write_no_report(): void
    {
        $client = $this->fakeClient();
        config(['openai.key' => null]);

        $this->artisan('evaluation:run', ['--modes' => 'ai', '--force' => true, '--output' => $this->report])->assertFailed();

        $this->assertSame([], $client->requests);
        $this->assertFileDoesNotExist($this->report);
    }

    public function test_ai_modes_ask_before_spending_tokens(): void
    {
        $this->configureAi();
        $client = $this->fakeClient();

        $this->artisan('evaluation:run', ['--modes' => 'ai', '--cases' => 'C01', '--output' => $this->report])
            ->expectsConfirmation('This sends 1 synthetic requests to OpenAI and uses paid tokens. Continue?', 'no')
            ->assertFailed();

        $this->assertSame([], $client->requests);
    }

    public function test_unknown_modes_and_cases_are_rejected(): void
    {
        $this->artisan('evaluation:run', ['--modes' => 'magic'])->assertExitCode(2);
        $this->artisan('evaluation:run', ['--cases' => 'C99'])->assertExitCode(2);
    }

    private function fakeClient(): FakeAIClient
    {
        $client = new FakeAIClient;
        $this->app->instance(AIClient::class, $client);

        return $client;
    }

    private function configureAi(): void
    {
        config(['openai.enabled' => true, 'openai.key' => 'test-key', 'openai.model' => 'fake-model']);
    }

    /**
     * @return array<string, mixed>
     */
    private function report(): array
    {
        return File::json($this->report);
    }
}
