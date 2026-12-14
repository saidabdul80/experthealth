<?php

namespace Tests\Feature;

use App\Enums\AiFailure;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class DocumentationAssistantTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'documentation.chat.enabled' => true,
            'openai.enabled' => true,
            'openai.key' => 'test-docs-key',
            'openai.model' => 'test-docs-model',
        ]);
    }

    public function test_questions_about_how_the_system_was_built_use_its_documentation_and_code(): void
    {
        $fake = $this->fakeAI()->willReturnRaw('{"reply":"Rules are stored in the database and evaluated in order of priority.","section_ids":[]}');

        $this->postJson('/docs/chat', ['message' => 'How does the rule engine work?'])
            ->assertOk()
            ->assertJsonPath('data.reply', 'Rules are stored in the database and evaluated in order of priority.');

        $instructions = $fake->requests[0]->instructions;

        foreach (['USER_GUIDE', 'TECHNICAL_DOCUMENTATION', '## File: docs/evaluation.md', '## File: docs/limitations.md', '### Database tables and columns', 'consultations: id', 'POST /api/consultations/{consultation}/messages', 'RuleEngine', 'test methods in'] as $expected) {
            $this->assertStringContainsString($expected, $instructions);
        }

        $this->assertStringNotContainsString('{{', $instructions);
        $this->assertStringNotContainsString('## Demo accounts', $instructions);
        $this->assertStringNotContainsString('admin@demo.test', $instructions);
        $this->assertStringNotContainsString('test-docs-key', $instructions);
        $this->assertStringNotContainsString('test-docs-model', $instructions);
        $this->assertStringNotContainsString('sessions: id', $instructions);
    }

    public function test_instructions_stay_the_same_between_questions(): void
    {
        $fake = $this->fakeAI()->willReturnRaw('{"reply":"First.","section_ids":[]}')->willReturnRaw('{"reply":"Second.","section_ids":[]}');

        $this->postJson('/docs/chat', ['message' => 'What is the architecture?'])->assertOk();
        $this->postJson('/docs/chat', ['message' => 'What was tested?'])->assertOk();

        $this->assertSame($fake->requests[0]->instructions, $fake->requests[1]->instructions);
    }

    public function test_a_reply_can_be_received_while_it_is_written(): void
    {
        $this->fakeAI()->willReturnRaw(json_encode([
            'reply' => 'Open **Patients**. Then choose **New consultation**.',
            'section_ids' => ['consultations'],
        ], JSON_THROW_ON_ERROR));

        $response = $this->postJson('/docs/chat', ['message' => 'How do I start a consultation?'], ['Accept' => 'text/event-stream'])
            ->assertOk()
            ->assertHeader('Content-Type', 'text/event-stream; charset=utf-8')
            ->assertHeader('X-Accel-Buffering', 'no');
        $events = $this->events($response);
        $done = array_pop($events);

        $this->assertSame(['reply'], array_values(array_unique(array_column($events, 'event'))));
        $this->assertSame('Open **Patients**. Then choose **New consultation**.', implode('', array_map(fn (array $event): string => $event['data']['text'], $events)));
        $this->assertSame(['event' => 'done', 'data' => ['data' => [
            'reply' => 'Open **Patients**. Then choose **New consultation**.',
            'sources' => [['id' => 'consultations', 'title' => 'Recording a consultation']],
        ]]], $done);
    }

    public function test_a_streamed_failure_ends_with_a_safe_error(): void
    {
        $this->fakeAI()->willFail(AiFailure::Authentication);

        $response = $this->postJson('/docs/chat', ['message' => 'Hello'], ['Accept' => 'text/event-stream'])->assertOk();

        $this->assertSame([['event' => 'error', 'data' => [
            'status' => 503,
            'message' => __('documentation.unavailable'),
        ]]], $this->events($response));
        $this->assertStringNotContainsString('fake-model', $response->streamedContent());
    }

    public function test_sentences_naming_the_ai_provider_are_withheld(): void
    {
        $this->fakeAI()->willReturnRaw('{"reply":"The assistant calls OpenAI. It sends a minimised context without names.","section_ids":[]}');

        $this->postJson('/docs/chat', ['message' => 'Which AI does it use?'])
            ->assertOk()
            ->assertJsonPath('data.reply', 'It sends a minimised context without names.');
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
