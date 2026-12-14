<?php

namespace App\Services\AI;

use App\Contracts\AIClient;
use App\Enums\AiFailure;
use App\Exceptions\AIServiceException;
use Closure;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use Illuminate\Support\Str;

/**
 * Adapter for the OpenAI Responses API. Responses are requested with
 * `store: false`, which stops the provider keeping them for later retrieval but
 * is not a promise of zero retention.
 */
class OpenAIClient implements AIClient
{
    private const array QUOTA_CODES = [
        'insufficient_quota',
        'credit_balance_exhausted',
        'organization_spend_limit_exceeded',
        'project_spend_limit_exceeded',
        'api_key_spend_limit_exceeded',
        'organization_usage_limit_exceeded',
    ];

    public function send(AIRequest $request): AIResponse
    {
        $this->ensureAvailable();

        $startedAt = hrtime(true);
        $response = $this->postWithRetry($this->payload($request));

        return $this->toResponse((array) $response->json(), $startedAt);
    }

    public function stream(AIRequest $request, Closure $onDelta): AIResponse
    {
        $this->ensureAvailable();

        $startedAt = hrtime(true);
        $response = $this->postWithRetry([...$this->payload($request), 'stream' => true], stream: true);
        $events = new ServerSentEvents($response->toPsrResponse()->getBody(), $startedAt + (int) config('openai.timeout') * 1_000_000_000);

        foreach ($events->read() as $event) {
            match ($event['type'] ?? null) {
                'response.output_text.delta' => $onDelta((string) ($event['delta'] ?? '')),
                'response.refusal.delta', 'response.refusal.done' => throw new AIServiceException(AiFailure::Refused),
                'response.failed', 'error' => throw new AIServiceException($this->streamFailure($event)),
                default => null,
            };

            if (in_array($event['type'] ?? null, ['response.completed', 'response.incomplete'], true)) {
                return $this->toResponse((array) ($event['response'] ?? []), $startedAt);
            }
        }

        throw new AIServiceException(AiFailure::Connection, 'stream ended early');
    }

    /**
     * @param  array<string, mixed>  $body
     */
    private function toResponse(array $body, int|float $startedAt): AIResponse
    {
        return new AIResponse(
            $this->outputText($body),
            (string) data_get($body, 'model', config('openai.model')),
            (int) data_get($body, 'usage.input_tokens', 0),
            (int) data_get($body, 'usage.output_tokens', 0),
            (int) round((hrtime(true) - $startedAt) / 1_000_000),
        );
    }

    /**
     * @param  array<string, mixed>  $event
     */
    private function streamFailure(array $event): AiFailure
    {
        $code = data_get($event, 'response.error.code') ?? data_get($event, 'code') ?? data_get($event, 'error.code');

        return match (true) {
            in_array($code, self::QUOTA_CODES, true) => AiFailure::QuotaExhausted,
            $code === 'rate_limit_exceeded' => AiFailure::RateLimited,
            default => AiFailure::ProviderError,
        };
    }

    private function ensureAvailable(): void
    {
        if (! config('openai.enabled')) {
            throw new AIServiceException(AiFailure::Disabled);
        }

        if (blank(config('openai.key')) || blank(config('openai.model'))) {
            throw new AIServiceException(AiFailure::NotConfigured);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(AIRequest $request): array
    {
        return array_filter([
            'model' => config('openai.model'),
            'instructions' => $request->instructions,
            'input' => $request->input,
            'store' => false,
            'max_output_tokens' => $request->maxOutputTokens ?? config('openai.max_output_tokens'),
            'safety_identifier' => $request->safetyIdentifier,
            'reasoning' => filled(config('openai.reasoning_effort')) ? ['effort' => config('openai.reasoning_effort')] : null,
            'text' => [
                'format' => [
                    'type' => 'json_schema',
                    'name' => $request->schemaName,
                    'strict' => true,
                    'schema' => $request->schema,
                ],
            ],
        ], fn (mixed $value): bool => $value !== null);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function postWithRetry(array $payload, bool $stream = false): Response
    {
        $maxAttempts = max(1, (int) config('openai.max_attempts'));

        for ($attempt = 1; ; $attempt++) {
            $isLastAttempt = $attempt >= $maxAttempts;

            try {
                $response = Http::withToken((string) config('openai.key'))
                    ->connectTimeout((int) config('openai.connect_timeout'))
                    ->timeout((int) config('openai.timeout'))
                    ->withOptions($stream ? ['stream' => true, 'read_timeout' => (int) config('openai.timeout')] : [])
                    ->accept($stream ? 'text/event-stream' : 'application/json')
                    ->post((string) config('openai.endpoint'), $payload);
            } catch (ConnectionException $exception) {
                // A timed-out generation may still be running, so it is not repeated.
                if (Str::contains($exception->getMessage(), ['timed out', 'cURL error 28'], ignoreCase: true)) {
                    throw new AIServiceException(AiFailure::Timeout);
                }

                if ($isLastAttempt) {
                    throw new AIServiceException(AiFailure::Connection);
                }

                $this->pause($attempt, null);

                continue;
            }

            if ($response->successful()) {
                return $response;
            }

            $failure = $this->failureFor($response);
            $retryAfter = $this->retryAfterSeconds($response);
            $waitIsAcceptable = $retryAfter === null || $retryAfter <= (int) config('openai.max_retry_wait_seconds');

            if ($isLastAttempt || ! $this->isTransient($response, $failure) || ! $waitIsAcceptable) {
                throw new AIServiceException($failure, 'HTTP '.$response->status());
            }

            $this->pause($attempt, $retryAfter);
        }
    }

    private function failureFor(Response $response): AiFailure
    {
        if ($response->status() === 429) {
            $isQuota = in_array($response->json('error.type'), self::QUOTA_CODES, true)
                || in_array($response->json('error.code'), self::QUOTA_CODES, true);

            return $isQuota ? AiFailure::QuotaExhausted : AiFailure::RateLimited;
        }

        return match ($response->status()) {
            401, 403 => AiFailure::Authentication,
            408, 504 => AiFailure::Timeout,
            default => AiFailure::ProviderError,
        };
    }

    private function isTransient(Response $response, AiFailure $failure): bool
    {
        return $failure === AiFailure::RateLimited || in_array($response->status(), [500, 502, 503], true);
    }

    private function retryAfterSeconds(Response $response): ?int
    {
        $header = $response->header('Retry-After');

        return is_numeric($header) ? max(0, (int) ceil((float) $header)) : null;
    }

    private function pause(int $attempt, ?int $retryAfterSeconds): void
    {
        $milliseconds = $retryAfterSeconds !== null
            ? $retryAfterSeconds * 1000
            : (2 ** ($attempt - 1)) * 500;

        Sleep::for($milliseconds + random_int(0, 250))->milliseconds();
    }

    /**
     * @param  array<string, mixed>  $body
     */
    private function outputText(array $body): string
    {
        $status = $body['status'] ?? null;

        if ($status !== 'completed') {
            throw new AIServiceException(
                $status === 'incomplete' ? AiFailure::Incomplete : AiFailure::ProviderError,
            );
        }

        $text = '';

        foreach ((array) ($body['output'] ?? []) as $item) {
            if (! is_array($item) || ($item['type'] ?? null) !== 'message') {
                continue;
            }

            foreach ((array) ($item['content'] ?? []) as $part) {
                $type = is_array($part) ? ($part['type'] ?? null) : null;

                if ($type === 'refusal') {
                    throw new AIServiceException(AiFailure::Refused);
                }

                if ($type === 'output_text' && is_string($part['text'] ?? null)) {
                    $text .= $part['text'];
                }
            }
        }

        if (trim($text) === '') {
            throw new AIServiceException(AiFailure::InvalidResponse, 'empty output');
        }

        return $text;
    }
}
