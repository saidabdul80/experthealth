<?php

namespace App\Http\Streaming;

use Closure;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/**
 * A response that sends named JSON events as they happen. An error after the
 * stream has started is sent as an `error` event, because the status code has
 * already gone.
 */
final class EventStream
{
    /**
     * @param  Closure(Closure(string, array<string, mixed>): void): void  $run  Receives the function that emits an event.
     * @param  Closure(Throwable): ?array{status: int, message: string}  $failure  Describes an exception, or null to report it and send a generic error.
     */
    public static function response(Closure $run, Closure $failure): StreamedResponse
    {
        return response()->stream(function () use ($run, $failure): void {
            // The work finishes and is saved even if the browser goes away.
            ignore_user_abort(true);

            try {
                $run(self::emit(...));
            } catch (Throwable $exception) {
                $error = $failure($exception);

                if ($error === null) {
                    report($exception);
                    $error = ['status' => 500, 'message' => (string) __('assistant.stream_failed')];
                }

                self::emit('error', $error);
            }
        }, 200, [
            'Content-Type' => 'text/event-stream',
            'Cache-Control' => 'no-cache, no-store, no-transform',
            'X-Accel-Buffering' => 'no',
        ]);
    }

    /**
     * @return Closure(Throwable): ?array{status: int, message: string}
     */
    public static function httpFailures(): Closure
    {
        return fn (Throwable $exception): ?array => $exception instanceof HttpExceptionInterface
            ? ['status' => $exception->getStatusCode(), 'message' => $exception->getMessage()]
            : null;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private static function emit(string $event, array $data): void
    {
        echo "event: {$event}\ndata: ".json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)."\n\n";

        if (ob_get_level() > 0) {
            ob_flush();
        }

        flush();
    }
}
