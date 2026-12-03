<?php

namespace App\Services\AI;

use App\Contracts\AIClient;
use App\Enums\AiFailure;
use App\Exceptions\AIServiceException;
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
        $latencyMs = (int) round((hrtime(true) - $startedAt) / 1_000_000);

        return new AIResponse(
            $this->outputText($response),
            (string) $response->json('model', config('openai.model')),
            (int) $response->json('usage.input_tokens', 0),
            (int) $response->json('usage.output_tokens', 0),
            $latencyMs,
        );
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
            'max_output_tokens' => config('openai.max_output_tokens'),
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
    private function postWithRetry(array $payload): Response
    {
        $maxAttempts = max(1, (int) config('openai.max_attempts'));

        for ($attempt = 1; ; $attempt++) {
            $isLastAttempt = $attempt >= $maxAttempts;

            try {
                $response = Http::withToken((string) config('openai.key'))
                    ->connectTimeout((int) config('openai.connect_timeout'))
                    ->timeout((int) config('openai.timeout'))
                    ->acceptJson()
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

    private function outputText(Response $response): string
    {
        if ($response->json('status') !== 'completed') {
            throw new AIServiceException(
                $response->json('status') === 'incomplete' ? AiFailure::Incomplete : AiFailure::ProviderError,
            );
        }

        $text = '';

        foreach ((array) $response->json('output', []) as $item) {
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
