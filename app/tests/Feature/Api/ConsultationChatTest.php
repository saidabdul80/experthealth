<?php

namespace Tests\Feature\Api;

use App\Enums\AiFailure;
use App\Enums\ReplyScope;
use App\Models\AiAssessment;
use App\Models\Consultation;
use App\Models\Patient;
use App\Models\User;
use App\Models\VitalSign;
use App\Services\AI\SystemPrompt;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class ConsultationChatTest extends TestCase
{
    use LazilyRefreshDatabase;

    private User $user;

    private Consultation $consultation;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->consultation = Consultation::factory()
            ->for(Patient::factory()->create(['facility_id' => $this->user->facility_id]))
            ->create(['staff_id' => $this->user->id]);
    }

    public function test_reply_is_streamed_before_the_result(): void
    {
        $this->fakeAI()->willReturn(['reply' => 'Test for malaria today. Is she drinking?']);

        $events = $this->events($this->stream('What next?')->assertOk()->assertHeader('X-Accel-Buffering', 'no'));

        $this->assertSame(['reply', 'reply', 'done'], array_column($events, 'event'));
        $this->assertSame('Test for malaria today.', $events[0]['data']['text']);
        $this->assertSame(' Is she drinking?', $events[1]['data']['text']);
        $this->assertSame('Test for malaria today. Is she drinking?', $events[2]['data']['data']['assessment']['output']['reply']);
        $this->assertSame(['user', 'assistant'], array_column($events[2]['data']['data']['messages'], 'role'));
        $this->assertSame($this->consultation->id, $events[2]['data']['data']['consultation']['id']);
    }

    public function test_assessment_without_a_message_can_be_streamed(): void
    {
        $this->fakeAI()->willReturn();

        $response = $this->actingAs($this->user)->postJson("/api/consultations/{$this->consultation->id}/assessments", [], $this->streamHeaders('assess-key-1'));

        $this->assertSame('done', last($this->events($response))['event']);
        $this->assertDatabaseHas('ai_assessments', ['status' => 'completed', 'scope' => 'clinical']);
    }

    public function test_streamed_text_is_withdrawn_when_the_answer_fails_validation(): void
    {
        $this->fakeAI()->willReturn(['reply' => 'Test for malaria today.', 'source_ids' => ['KB-404']]);

        $events = $this->events($this->stream('What next?'));

        $this->assertSame('reply', $events[0]['event']);
        $this->assertSame('invalid_response', last($events)['data']['data']['assessment']['failure_code']);
        $this->assertNull(last($events)['data']['data']['assessment']['output']);
        $this->assertDatabaseMissing('ai_messages', ['role' => 'assistant']);
    }

    public function test_failure_is_reported_in_the_stream_with_the_alerts(): void
    {
        $this->fakeAI()->willFail(AiFailure::Timeout);
        VitalSign::factory()->for($this->consultation)->create(['spo2' => 85]);

        $events = $this->events($this->stream('What next?'));

        $this->assertCount(1, $events);
        $this->assertSame(AiFailure::Timeout->message(), $events[0]['data']['data']['assessment']['failure_message']);
        $this->assertSame('severe_breathing_difficulty', $events[0]['data']['data']['consultation']['picture']['alerts'][0]['code']);
    }

    public function test_conflict_is_reported_in_the_stream(): void
    {
        $this->fakeAI();
        Cache::lock("consultation-assessment:{$this->consultation->id}", 60)->get();

        $events = $this->events($this->stream('What next?'));

        $this->assertSame([['event' => 'error', 'status' => 409]], [['event' => $events[0]['event'], 'status' => $events[0]['data']['status']]]);
    }

    public function test_access_and_input_are_checked_before_streaming(): void
    {
        $fake = $this->fakeAI();
        $url = "/api/consultations/{$this->consultation->id}/messages";

        $this->actingAs($this->user)->postJson($url, ['content' => ''], $this->streamHeaders())->assertUnprocessable();
        $this->actingAs($this->user)->postJson($url, ['content' => str_repeat('a', config('assistant.limits.message_characters') + 1)], $this->streamHeaders())->assertUnprocessable();
        $this->actingAs(User::factory()->create())->postJson($url, ['content' => 'Hi'], $this->streamHeaders())->assertNotFound();

        $this->assertSame([], $fake->requests);
    }

    #[TestWith(['conversational'])]
    #[TestWith(['out_of_scope'])]
    public function test_a_message_without_clinical_content_leaves_no_findings(string $scope): void
    {
        $this->fakeAI()->willReturn(['scope' => $scope, 'reply' => 'Hello, how can I help?', 'urgency' => 'emergency_review']);

        $this->actingAs($this->user)->ask('hello')
            ->assertJsonPath('data.assessment.output.differential_diagnoses', [])
            ->assertJsonPath('data.assessment.output.follow_up_questions', [])
            ->assertJsonPath('data.assessment.urgency', 'undetermined')
            ->assertJsonPath('data.messages.1.content', 'Hello, how can I help?')
            ->assertJsonPath('data.consultation.latest_assessment', null);
    }

    public function test_small_talk_keeps_the_last_assessment_and_its_urgency(): void
    {
        $this->fakeAI()
            ->willReturn(['urgency' => 'emergency_review'])
            ->willReturn(['scope' => 'conversational', 'reply' => 'You’re welcome.', 'urgency' => 'routine_review']);

        $first = $this->actingAs($this->user)->ask('Assess please')->json('data.assessment.id');
        $this->ask('thanks', 'request-key-2')
            ->assertJsonPath('data.assessment.urgency', 'emergency_review')
            ->assertJsonPath('data.consultation.latest_assessment.id', $first);

        $this->assertSame(ReplyScope::Conversational, AiAssessment::query()->latest('id')->first()?->scope);
    }

    public function test_a_failed_attempt_is_shown_as_the_latest_assessment(): void
    {
        $this->fakeAI()->willReturn()->willFail(AiFailure::Timeout);

        $this->actingAs($this->user)->ask('First')->assertCreated();
        $this->ask('Second', 'request-key-2')->assertJsonPath('data.consultation.latest_assessment.status', 'failed');
    }

    public function test_later_turns_receive_the_replies_and_questions_already_given(): void
    {
        $fake = $this->fakeAI()->willReturn(['reply' => 'Let’s test her first.', 'follow_up_questions' => ['Is she vomiting?']])->willReturn();

        $this->actingAs($this->user)->ask('What next?')->assertCreated();
        $this->ask('And then?', 'request-key-2')->assertCreated();

        $this->assertSame("Let’s test her first.\n\n- Is she vomiting?", $fake->requests[1]->input[1]['content']);
    }

    public function test_guidance_lists_only_what_this_person_can_do(): void
    {
        $this->user->update(['can_sign_off' => false]);
        $fake = $this->fakeAI()->willReturn(['next_action' => 'record_vitals'])->willReturn(['next_action' => 'clinical_review']);

        $this->actingAs($this->user)->ask('What next?')->assertJsonPath('data.assessment.output.next_action', 'record_vitals');
        $this->ask('And then?', 'request-key-2')->assertJsonPath('data.assessment.output.next_action', 'none');

        $this->assertStringContainsString('Record vital signs', $fake->sentText());
        $this->assertStringContainsString('request_review', $fake->requests[0]->input[0]['content']);
        $this->assertStringNotContainsString('clinical_review', $fake->requests[0]->input[0]['content']);
        $this->assertStringContainsString('"not_recorded":["vital signs"', $fake->requests[0]->input[0]['content']);
    }

    public function test_clinician_is_guided_to_the_clinical_review(): void
    {
        $this->user->update(['can_sign_off' => true]);
        $this->fakeAI()->willReturn(['next_action' => 'clinical_review']);

        $this->actingAs($this->user)->ask('Am I ready to decide?')->assertJsonPath('data.assessment.output.next_action', 'clinical_review');
    }

    public function test_instructions_follow_the_configuration(): void
    {
        $before = SystemPrompt::version();
        config([
            'assistant.name' => 'Ward Companion',
            'assistant.setting' => 'Sokoto State',
            'assistant.scope.out_of_scope' => ['weather forecasts'],
        ]);

        $this->assertStringContainsString('You are the Ward Companion', SystemPrompt::text());
        $this->assertStringContainsString('Sokoto State', SystemPrompt::text());
        $this->assertStringContainsString('weather forecasts', SystemPrompt::text());
        $this->assertStringNotContainsString('{{', SystemPrompt::text());
        $this->assertNotSame($before, SystemPrompt::version());
        $this->assertLessThanOrEqual(32, strlen(SystemPrompt::version()));
    }

    private function stream(string $content): TestResponse
    {
        return $this->actingAs($this->user)->postJson("/api/consultations/{$this->consultation->id}/messages", ['content' => $content], $this->streamHeaders());
    }

    private function ask(string $content, string $key = 'request-key-1'): TestResponse
    {
        return $this->postJson("/api/consultations/{$this->consultation->id}/messages", ['content' => $content], ['Idempotency-Key' => $key]);
    }

    /**
     * @return array<string, string>
     */
    private function streamHeaders(string $key = 'request-key-1'): array
    {
        return ['Idempotency-Key' => $key, 'Accept' => 'text/event-stream'];
    }

    /**
     * @return list<array{event: string, data: array<string, mixed>}>
     */
    private function events(TestResponse $response): array
    {
        $blocks = array_filter(explode("\n\n", $response->streamedContent()));

        return array_values(array_map(function (string $block): array {
            [$event, $data] = explode("\n", $block, 2);

            return ['event' => substr($event, strlen('event: ')), 'data' => json_decode(substr($data, strlen('data: ')), true, flags: JSON_THROW_ON_ERROR)];
        }, $blocks));
    }
}
