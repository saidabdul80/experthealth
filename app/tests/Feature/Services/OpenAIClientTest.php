<?php

namespace Tests\Feature\Services;

use App\Enums\AiFailure;
use App\Exceptions\AIServiceException;
use App\Services\AI\AIRequest;
use App\Services\AI\AssessmentSchema;
use App\Services\AI\OpenAIClient;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class OpenAIClientTest extends TestCase
{
    private const string ENDPOINT = 'api.openai.com/v1/responses';

    protected function setUp(): void
    {
        parent::setUp();

        config(['openai.enabled' => true, 'openai.key' => 'test-key', 'openai.model' => 'configured-model', 'openai.max_attempts' => 2]);
    }

    public function test_sends_a_strict_schema_request_without_provider_storage(): void
    {
        Http::fake([self::ENDPOINT => Http::response($this->body())]);

        $response = (new OpenAIClient)->send($this->request());

        $this->assertSame('{"ok":true}', $response->text);
        $this->assertSame([11, 7], [$response->inputTokens, $response->outputTokens]);
        Http::assertSent(fn (Request $request): bool => $request->hasHeader('Authorization', 'Bearer test-key')
            && $request['model'] === 'configured-model'
            && $request['store'] === false
            && $request['text']['format']['type'] === 'json_schema'
            && $request['text']['format']['strict'] === true
            && $request['text']['format']['schema']['additionalProperties'] === false
            && $request['reasoning']['effort'] === config('openai.reasoning_effort'));
    }

    public function test_retries_a_server_error_once(): void
    {
        Sleep::fake();
        Http::fake([self::ENDPOINT => Http::sequence()->push([], 503)->push($this->body())]);

        $this->assertSame('{"ok":true}', (new OpenAIClient)->send($this->request())->text);
        Http::assertSentCount(2);
        Sleep::assertSleptTimes(1);
    }

    public function test_gives_up_after_the_last_attempt(): void
    {
        Sleep::fake();
        Http::fake([self::ENDPOINT => Http::response([], 500)]);

        $this->assertFailsWith(AiFailure::ProviderError);
        Http::assertSentCount(2);
    }

    public function test_does_not_wait_for_a_long_retry_after(): void
    {
        Sleep::fake();
        Http::fake([self::ENDPOINT => Http::response(['error' => ['type' => 'rate_limit_error']], 429, ['Retry-After' => '60'])]);

        $this->assertFailsWith(AiFailure::RateLimited);
        Http::assertSentCount(1);
        Sleep::assertNeverSlept();
    }

    #[TestWith(['insufficient_quota', null])]
    #[TestWith([null, 'credit_balance_exhausted'])]
    public function test_never_retries_an_exhausted_quota(?string $type, ?string $code): void
    {
        Sleep::fake();
        Http::fake([self::ENDPOINT => Http::response(['error' => ['type' => $type, 'code' => $code]], 429)]);

        $this->assertFailsWith(AiFailure::QuotaExhausted);
        Http::assertSentCount(1);
    }

    public function test_never_retries_rejected_credentials(): void
    {
        Http::fake([self::ENDPOINT => Http::response([], 401)]);

        $this->assertFailsWith(AiFailure::Authentication);
        Http::assertSentCount(1);
    }

    public function test_does_not_repeat_a_timed_out_generation(): void
    {
        Http::fake([self::ENDPOINT => Http::failedConnection('cURL error 28: Operation timed out')]);

        $this->assertFailsWith(AiFailure::Timeout);
        Http::assertSentCount(1);
    }

    public function test_reports_a_refusal(): void
    {
        Http::fake([self::ENDPOINT => Http::response($this->body(['type' => 'refusal', 'refusal' => 'No.']))]);

        $this->assertFailsWith(AiFailure::Refused);
    }

    public function test_discards_an_incomplete_answer(): void
    {
        Http::fake([self::ENDPOINT => Http::response([...$this->body(), 'status' => 'incomplete', 'incomplete_details' => ['reason' => 'max_output_tokens']])]);

        $this->assertFailsWith(AiFailure::Incomplete);
    }

    public function test_makes_no_request_while_disabled_or_unconfigured(): void
    {
        Http::fake([self::ENDPOINT => Http::response($this->body())]);

        config(['openai.enabled' => false]);
        $this->assertFailsWith(AiFailure::Disabled);

        config(['openai.enabled' => true, 'openai.key' => null]);
        $this->assertFailsWith(AiFailure::NotConfigured);

        Http::assertNothingSent();
    }

    public function test_streams_the_answer_and_returns_the_whole_of_it(): void
    {
        Http::fake([self::ENDPOINT => Http::response($this->sse([
            ['type' => 'response.created'],
            ['type' => 'response.output_text.delta', 'delta' => '{"ok"'],
            ['type' => 'response.output_text.delta', 'delta' => ':true}'],
            ['type' => 'response.completed', 'response' => $this->body()],
        ]))]);
        $deltas = [];

        $response = (new OpenAIClient)->stream($this->request(), function (string $delta) use (&$deltas): void {
            $deltas[] = $delta;
        });

        $this->assertSame(['{"ok"', ':true}'], $deltas);
        $this->assertSame(['{"ok":true}', 'configured-model', 11, 7], [$response->text, $response->model, $response->inputTokens, $response->outputTokens]);
        Http::assertSent(fn (Request $request): bool => $request['stream'] === true && $request['store'] === false);
    }

    /**
     * @param  array<string, mixed>  $event
     */
    #[TestWith([['type' => 'response.refusal.delta', 'delta' => 'No'], AiFailure::Refused])]
    #[TestWith([['type' => 'response.incomplete', 'response' => ['status' => 'incomplete']], AiFailure::Incomplete])]
    #[TestWith([['type' => 'response.failed', 'response' => ['error' => ['code' => 'server_error']]], AiFailure::ProviderError])]
    #[TestWith([['type' => 'response.failed', 'response' => ['error' => ['code' => 'rate_limit_exceeded']]], AiFailure::RateLimited])]
    #[TestWith([['type' => 'error', 'code' => 'insufficient_quota'], AiFailure::QuotaExhausted])]
    #[TestWith([['type' => 'response.output_text.delta', 'delta' => 'cut off'], AiFailure::Connection])]
    public function test_reports_how_a_stream_failed(array $event, AiFailure $failure): void
    {
        Http::fake([self::ENDPOINT => Http::response($this->sse([['type' => 'response.created'], $event]))]);

        $this->assertStreamFailsWith($failure);
    }

    public function test_stops_a_stream_at_the_deadline(): void
    {
        config(['openai.timeout' => 0]);
        Http::fake([self::ENDPOINT => Http::response($this->sse([['type' => 'response.completed', 'response' => $this->body()]]))]);

        $this->assertStreamFailsWith(AiFailure::Timeout);
    }

    public function test_rejected_stream_request_is_reported(): void
    {
        Http::fake([self::ENDPOINT => Http::response(['error' => ['code' => 'insufficient_quota']], 429)]);

        $this->assertStreamFailsWith(AiFailure::QuotaExhausted);
        Http::assertSentCount(1);
    }

    private function assertStreamFailsWith(AiFailure $failure): void
    {
        try {
            (new OpenAIClient)->stream($this->request(), fn (string $delta): null => null);
            $this->fail('The stream should have failed.');
        } catch (AIServiceException $exception) {
            $this->assertSame($failure, $exception->failure);
        }
    }

    /**
     * @param  list<array<string, mixed>>  $events
     */
    private function sse(array $events): string
    {
        return implode('', array_map(fn (array $event): string => "event: {$event['type']}\r\ndata: ".json_encode($event)."\r\n\r\n", $events));
    }

    private function assertFailsWith(AiFailure $failure): void
    {
        try {
            (new OpenAIClient)->send($this->request());
            $this->fail('The request should have failed.');
        } catch (AIServiceException $exception) {
            $this->assertSame($failure, $exception->failure);
            $this->assertStringNotContainsString('test-key', $exception->getMessage());
        }
    }

    private function request(): AIRequest
    {
        return new AIRequest('instructions', [['role' => 'user', 'content' => 'hello']], AssessmentSchema::NAME, AssessmentSchema::definition());
    }

    /**
     * @param  array<string, string>|null  $part
     * @return array<string, mixed>
     */
    private function body(?array $part = null): array
    {
        return [
            'id' => 'resp_test',
            'model' => 'configured-model',
            'status' => 'completed',
            'output' => [
                ['type' => 'reasoning', 'summary' => []],
                ['type' => 'message', 'role' => 'assistant', 'content' => [$part ?? ['type' => 'output_text', 'text' => '{"ok":true}']]],
            ],
            'usage' => ['input_tokens' => 11, 'output_tokens' => 7],
        ];
    }
}
