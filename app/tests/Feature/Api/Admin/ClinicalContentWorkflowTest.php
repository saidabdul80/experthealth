<?php

namespace Tests\Feature\Api\Admin;

use App\Enums\RuleStatus;
use App\Models\DiagnosisRule;
use App\Models\Disease;
use App\Models\KnowledgeDocument;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ClinicalContentWorkflowTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_rule_goes_from_draft_to_active_through_a_reviewer(): void
    {
        $admin = User::factory()->administrator()->create();
        $reviewer = User::factory()->clinician()->create();

        $id = $this->actingAs($admin)->postJson('/api/admin/rules', $this->rulePayload())->assertCreated()->assertJsonPath('data.status', 'draft')->json('data.id');
        $this->postJson("/api/admin/rules/{$id}/activate")->assertConflict();
        $this->postJson("/api/admin/rules/{$id}/submit")->assertOk()->assertJsonPath('data.status', 'in_review');
        $this->postJson("/api/admin/rules/{$id}/review", ['decision' => 'approve'])->assertForbidden();

        $this->actingAs($reviewer)->postJson("/api/admin/rules/{$id}/review", ['decision' => 'approve'])->assertOk()->assertJsonPath('data.status', 'approved');
        $this->actingAs($admin)->postJson("/api/admin/rules/{$id}/activate")->assertOk()->assertJsonPath('data.status', 'active');

        $this->assertSame($reviewer->id, DiagnosisRule::query()->findOrFail($id)->reviewed_by);
    }

    public function test_author_cannot_review_their_own_rule(): void
    {
        $author = User::factory()->administrator()->clinician()->create();
        $rule = DiagnosisRule::factory()->inReview()->create(['created_by' => $author->id]);

        $this->actingAs($author)->postJson("/api/admin/rules/{$rule->id}/review", ['decision' => 'approve'])
            ->assertForbidden()
            ->assertJsonPath('message', 'You cannot review content you wrote yourself.');
    }

    public function test_rejection_returns_the_rule_to_draft_with_notes(): void
    {
        $rule = DiagnosisRule::factory()->inReview()->create();
        $this->actingAs(User::factory()->clinician()->create());

        $this->postJson("/api/admin/rules/{$rule->id}/review", ['decision' => 'reject'])->assertUnprocessable()->assertJsonValidationErrors('notes');
        $this->postJson("/api/admin/rules/{$rule->id}/review", ['decision' => 'reject', 'notes' => 'Cite a guideline.'])->assertOk()->assertJsonPath('data.status', 'draft')->assertJsonPath('data.review_notes', 'Cite a guideline.');
    }

    public function test_activating_a_version_retires_the_previous_one(): void
    {
        $admin = User::factory()->administrator()->create();
        $live = DiagnosisRule::factory()->active()->create(['rule_key' => 'fever_rule']);

        $this->actingAs($admin)->putJson("/api/admin/rules/{$live->id}", $this->rulePayload())->assertConflict();
        $id = $this->postJson("/api/admin/rules/{$live->id}/versions")->assertCreated()->assertJsonPath('data.version', 2)->json('data.id');

        $next = DiagnosisRule::query()->findOrFail($id);
        $next->update(['status' => RuleStatus::Approved, 'reviewed_by' => User::factory()->clinician()->create()->id]);
        $this->postJson("/api/admin/rules/{$id}/activate")->assertOk();

        $this->assertSame(RuleStatus::Inactive, $live->refresh()->status);
        $this->assertSame(RuleStatus::Active, $next->refresh()->status);
    }

    public function test_unreviewed_rule_cannot_be_reactivated_into_live_use(): void
    {
        $rule = DiagnosisRule::factory()->create(['status' => RuleStatus::Inactive]);

        $this->actingAs(User::factory()->administrator()->create())->postJson("/api/admin/rules/{$rule->id}/activate")->assertConflict();

        $this->assertSame(RuleStatus::Inactive, $rule->refresh()->status);
    }

    /**
     * @return array<string, array{array<mixed>}>
     */
    public static function invalidConditions(): array
    {
        $leaf = ['field' => 'vitals.temperature_c', 'operator' => 'gte', 'value' => 38];

        return [
            'no group' => [$leaf],
            'empty group' => [['all' => []]],
            'unknown field' => [['all' => [[...$leaf, 'field' => 'users.password']]]],
            'unknown operator' => [['all' => [[...$leaf, 'operator' => 'system']]]],
            'text for a number' => [['all' => [[...$leaf, 'value' => '38; DROP TABLE users']]]],
            'choice outside its options' => [['all' => [['field' => 'patient.sex', 'operator' => 'eq', 'value' => 'other']]]],
            'extra key' => [['all' => [[...$leaf, 'php' => 'phpinfo()']]]],
            'reversed range' => [['all' => [[...$leaf, 'operator' => 'between', 'value' => [40, 38]]]]],
            'too deep' => [['all' => [['any' => [['all' => [['any' => [['all' => [$leaf]]]]]]]]]]],
            'too many' => [['all' => array_fill(0, 41, $leaf)]],
        ];
    }

    /**
     * @param  array<mixed>  $conditions
     */
    #[DataProvider('invalidConditions')]
    public function test_unsafe_or_invalid_conditions_are_rejected(array $conditions): void
    {
        $this->actingAs(User::factory()->administrator()->create())
            ->postJson('/api/admin/rules', [...$this->rulePayload(), 'conditions' => $conditions])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('conditions');

        $this->assertDatabaseEmpty('diagnosis_rules');
    }

    public function test_conditions_can_be_tried_on_sample_findings_without_saving(): void
    {
        $this->actingAs(User::factory()->administrator()->create());
        $conditions = ['all' => [['field' => 'vitals.temperature_c', 'operator' => 'gte', 'value' => 38]]];

        $this->postJson('/api/admin/rules/test', ['conditions' => $conditions, 'facts' => ['vitals.temperature_c' => 39]])->assertOk()->assertJsonPath('data.truth', 'true');
        $this->postJson('/api/admin/rules/test', ['conditions' => $conditions, 'facts' => []])->assertOk()->assertJsonPath('data.truth', 'unknown')->assertJsonPath('data.missing', ['Temperature (°C)']);

        $this->assertDatabaseEmpty('diagnosis_rules');
    }

    public function test_document_is_searchable_only_after_review_and_publication(): void
    {
        $admin = User::factory()->administrator()->create();
        $file = UploadedFile::fake()->createWithContent('fever.md', "# Fever\n\nFever has many causes and needs a careful assessment.\n\n# Testing\n\nTest before treatment decisions.");

        $id = $this->actingAs($admin)->postJson('/api/admin/knowledge-documents', ['title' => 'Fever guide', 'source_url' => 'https://example.org/fever', 'file' => $file])->assertCreated()->json('data.id');
        $this->postJson("/api/admin/knowledge-documents/{$id}/publish")->assertConflict();
        $this->postJson("/api/admin/knowledge-documents/{$id}/submit")->assertOk();
        $this->assertDatabaseEmpty('knowledge_chunks');

        $this->actingAs(User::factory()->clinician()->create())->postJson("/api/admin/knowledge-documents/{$id}/review", ['decision' => 'approve'])->assertOk();
        $this->actingAs($admin)->postJson("/api/admin/knowledge-documents/{$id}/publish")->assertOk()->assertJsonPath('data.status', 'published');

        $this->assertDatabaseHas('knowledge_chunks', ['knowledge_document_id' => $id, 'section' => 'Testing', 'content' => 'Test before treatment decisions.']);
        $this->putJson("/api/admin/knowledge-documents/{$id}", ['title' => 'Changed', 'content' => str_repeat('text ', 20)])->assertConflict();
    }

    public function test_script_links_and_binary_uploads_are_rejected(): void
    {
        $this->actingAs(User::factory()->administrator()->create());

        $this->postJson('/api/admin/knowledge-documents', ['title' => 'x', 'content' => str_repeat('text ', 20), 'source_url' => 'javascript:alert(1)'])->assertUnprocessable()->assertJsonValidationErrors('source_url');
        $this->postJson('/api/admin/knowledge-documents', ['title' => 'x', 'file' => UploadedFile::fake()->image('scan.png')])->assertUnprocessable()->assertJsonValidationErrors('file');
        $this->assertDatabaseEmpty('knowledge_documents');
    }

    public function test_staff_without_sign_off_cannot_see_or_change_clinical_content(): void
    {
        $rule = DiagnosisRule::factory()->inReview()->create();
        $document = KnowledgeDocument::factory()->inReview()->create();
        $this->actingAs(User::factory()->create());

        $this->getJson('/api/admin/rules')->assertForbidden();
        $this->postJson('/api/admin/rules', $this->rulePayload())->assertForbidden();
        $this->postJson("/api/admin/rules/{$rule->id}/review", ['decision' => 'approve'])->assertForbidden();
        $this->postJson("/api/admin/knowledge-documents/{$document->id}/review", ['decision' => 'approve'])->assertForbidden();
    }

    public function test_reviewer_cannot_author_or_activate(): void
    {
        $rule = DiagnosisRule::factory()->create(['status' => RuleStatus::Approved]);
        $this->actingAs(User::factory()->clinician()->create());

        $this->postJson('/api/admin/rules', $this->rulePayload())->assertForbidden();
        $this->postJson("/api/admin/rules/{$rule->id}/activate")->assertForbidden();
    }

    /**
     * @return array<string, mixed>
     */
    private function rulePayload(): array
    {
        return [
            'rule_key' => 'sample_rule',
            'name' => 'Sample rule',
            'category' => 'diagnostic',
            'disease_id' => Disease::factory()->create()->id,
            'conditions' => ['all' => [['field' => 'vitals.temperature_c', 'operator' => 'gte', 'value' => 38]]],
            'output' => ['summary' => 'Consider testing.', 'urgency' => 'prompt_review', 'suggested_investigations' => [], 'considerations' => []],
            'priority' => 50,
            'source_reference' => 'Test reference',
        ];
    }
}
