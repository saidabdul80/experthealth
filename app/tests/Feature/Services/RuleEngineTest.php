<?php

namespace Tests\Feature\Services;

use App\Enums\RuleOutcome;
use App\Enums\RuleStatus;
use App\Enums\Urgency;
use App\Models\DiagnosisRule;
use App\Services\Clinical\ClinicalFacts;
use App\Services\Clinical\ClinicalSafetyService;
use App\Services\Clinical\RuleEngine;
use App\Services\Clinical\SafetyAlert;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class RuleEngineTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_several_rules_match_the_same_findings(): void
    {
        $malaria = DiagnosisRule::factory()->active()->create(['priority' => 20]);
        $typhoid = DiagnosisRule::factory()->active()->create(['priority' => 10, 'conditions' => ['any' => [['field' => 'symptoms.headache', 'operator' => 'eq', 'value' => 'present']]]]);

        $evaluations = app(RuleEngine::class)->evaluate(ClinicalFacts::fromArray(['vitals.temperature_c' => 39, 'symptoms.headache' => 'present']));

        $this->assertSame([$typhoid->id, $malaria->id], $evaluations->map(fn ($evaluation) => $evaluation->rule->id)->all());
        $this->assertTrue($evaluations->every(fn ($evaluation) => $evaluation->outcome === RuleOutcome::Matched));
    }

    public function test_rule_needing_an_unknown_finding_is_possible_but_not_matched(): void
    {
        DiagnosisRule::factory()->active()->create(['conditions' => ['all' => [
            ['field' => 'vitals.temperature_c', 'operator' => 'gte', 'value' => 38],
            ['field' => 'symptoms.chills', 'operator' => 'eq', 'value' => 'present'],
        ]], 'output' => ['summary' => 'x', 'urgency' => 'emergency_review', 'suggested_investigations' => [], 'considerations' => []]]);

        $evaluation = app(RuleEngine::class)->evaluate(ClinicalFacts::fromArray(['vitals.temperature_c' => 39]))->sole();

        $this->assertSame(RuleOutcome::Possible, $evaluation->outcome);
        $this->assertSame(Urgency::Undetermined, $evaluation->urgency());
    }

    #[TestWith([RuleStatus::Draft])]
    #[TestWith([RuleStatus::InReview])]
    #[TestWith([RuleStatus::Approved])]
    #[TestWith([RuleStatus::Inactive])]
    public function test_rule_that_is_not_live_is_ignored(RuleStatus $status): void
    {
        DiagnosisRule::factory()->create(['status' => $status]);

        $this->assertCount(0, app(RuleEngine::class)->evaluate(ClinicalFacts::fromArray(['vitals.temperature_c' => 39])));
    }

    public function test_demo_rules_only_match_while_they_are_enabled(): void
    {
        DiagnosisRule::factory()->demo()->create();
        $facts = ClinicalFacts::fromArray(['vitals.temperature_c' => 39]);

        $this->assertTrue(app(RuleEngine::class)->evaluate($facts)->sole()->isDemo());

        config(['clinical.demo_rules_enabled' => false]);
        $this->assertCount(0, app(RuleEngine::class)->evaluate($facts));
    }

    /**
     * @return array<string, array{array<string, mixed>, string, Urgency}>
     */
    public static function redFlags(): array
    {
        return [
            'severe chest pain' => [['symptoms.chest_pain' => 'present', 'symptoms.chest_pain.severity' => 'severe'], 'severe_chest_pain', Urgency::EmergencyReview],
            'chest pain of unknown severity' => [['symptoms.chest_pain' => 'present'], 'chest_pain', Urgency::PromptReview],
            'low oxygen' => [['vitals.spo2' => 89], 'severe_breathing_difficulty', Urgency::EmergencyReview],
            'altered consciousness' => [['symptoms.altered_consciousness' => 'present'], 'altered_consciousness', Urgency::EmergencyReview],
            'adult hypotension' => [['patient.age_years' => 40, 'vitals.systolic_bp' => 84], 'adult_hypotension', Urgency::EmergencyReview],
            'young infant with fever' => [['patient.age_months' => 1, 'vitals.temperature_c' => 38.2], 'young_infant_fever', Urgency::EmergencyReview],
            'critical glucose' => [['investigations.random_glucose.value' => 2.1], 'critical_glucose', Urgency::EmergencyReview],
        ];
    }

    /**
     * @param  array<string, mixed>  $facts
     */
    #[DataProvider('redFlags')]
    public function test_built_in_safety_check_raises_an_alert(array $facts, string $code, Urgency $urgency): void
    {
        $alerts = app(ClinicalSafetyService::class)->evaluate(ClinicalFacts::fromArray($facts));

        $this->assertSame($code, $alerts->sole()->code);
        $this->assertSame($urgency, $alerts->sole()->urgency);
    }

    public function test_unknown_findings_raise_no_alert(): void
    {
        $facts = ClinicalFacts::fromArray(['patient.age_years' => 40, 'symptoms.chest_pain' => 'unknown', 'symptoms.breathlessness' => 'absent']);

        $this->assertCount(0, app(ClinicalSafetyService::class)->evaluate($facts));
    }

    public function test_matched_safety_rule_becomes_an_alert_of_at_least_prompt_urgency(): void
    {
        DiagnosisRule::factory()->active()->safety()->create(['rule_key' => 'custom_flag']);

        $alerts = app(ClinicalSafetyService::class)->evaluate(ClinicalFacts::fromArray(['vitals.temperature_c' => 38.4]));

        $this->assertSame(['custom_flag'], $alerts->map(fn (SafetyAlert $alert) => $alert->code)->all());
        $this->assertSame(Urgency::PromptReview, $alerts->sole()->urgency);
    }
}
