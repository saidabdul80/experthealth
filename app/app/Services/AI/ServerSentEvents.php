<?php

namespace App\Services\AI;

use App\Enums\AiFailure;
use App\Exceptions\AIServiceException;
use Generator;
use Psr\Http\Message\StreamInterface;
use RuntimeException;

/**
 * Reads JSON events from a streamed response body until it ends or the deadline
 * passes.
 */
final class ServerSentEvents
{
    private const int READ_BYTES = 1024;

    /**
     * @param  int|float  $deadline  From hrtime(true), in nanoseconds.
     */
    public function __construct(private readonly StreamInterface $body, private readonly int|float $deadline) {}

    /**
     * @return Generator<int, array<string, mixed>>
     *
     * @throws AIServiceException
     */
    public function read(): Generator
    {
        $buffer = '';

        while (! $this->body->eof()) {
            $buffer = str_replace("\r\n", "\n", $buffer.$this->chunk());

            while (($end = strpos($buffer, "\n\n")) !== false) {
                $event = $this->decode(substr($buffer, 0, $end));
                $buffer = substr($buffer, $end + 2);

                if ($event !== null) {
                    yield $event;
                }
            }
        }

        $event = $this->decode($buffer);

        if ($event !== null) {
            yield $event;
        }
    }

    private function chunk(): string
    {
        try {
            $chunk = $this->body->read(self::READ_BYTES);
        } catch (RuntimeException) {
            throw new AIServiceException(AiFailure::Connection, 'stream interrupted');
        }

        if (hrtime(true) >= $this->deadline || ($this->body->getMetadata()['timed_out'] ?? false)) {
            throw new AIServiceException(AiFailure::Timeout);
        }

        return $chunk;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function decode(string $event): ?array
    {
        $data = '';

        foreach (explode("\n", $event) as $line) {
            if (str_starts_with($line, 'data:')) {
                $data .= ltrim(substr($line, 5));
            }
        }

        $decoded = json_decode($data, true);

        return is_array($decoded) ? $decoded : null;
    }
}
