<?php

namespace App\Http\Controllers\Api;

use App\Http\Resources\AiAssessmentResource;
use App\Http\Resources\AiMessageResource;
use App\Http\Resources\ConsultationResource;
use App\Models\AiAssessment;
use App\Models\Consultation;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/**
 * Shared reply for messages and reassessments. A failed AI step is still a
 * successful request: the rule results and alerts in it remain usable.
 *
 * A client that accepts an event stream receives the reply while it is written,
 * followed by the same payload that other clients receive.
 */
final class AssessmentResponse
{
    /**
     * @param  Closure((Closure(string): void)|null): AiAssessment  $assess
     */
    public static function make(Request $request, Consultation $consultation, Closure $assess): Response
    {
        if (in_array('text/event-stream', $request->getAcceptableContentTypes(), true)) {
            return self::stream($consultation, $assess);
        }

        return response()->json(['data' => self::payload($consultation, $assess(null))], 201);
    }

    /**
     * @param  Closure((Closure(string): void)|null): AiAssessment  $assess
     */
    private static function stream(Consultation $consultation, Closure $assess): StreamedResponse
    {
        return response()->stream(function () use ($consultation, $assess): void {
            // The assessment is saved even if the browser goes away.
            ignore_user_abort(true);

            try {
                $assessment = $assess(fn (string $text) => self::emit('reply', ['text' => $text]));

                self::emit('done', ['data' => self::payload($consultation, $assessment)]);
            } catch (HttpExceptionInterface $exception) {
                self::emit('error', ['status' => $exception->getStatusCode(), 'message' => $exception->getMessage()]);
            } catch (Throwable $exception) {
                report($exception);
                self::emit('error', ['status' => 500, 'message' => __('assistant.stream_failed')]);
            }
        }, 200, [
            'Content-Type' => 'text/event-stream',
            'Cache-Control' => 'no-cache, no-transform',
            'X-Accel-Buffering' => 'no',
        ]);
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

    /**
     * @return array<string, mixed>
     */
    private static function payload(Consultation $consultation, AiAssessment $assessment): array
    {
        return [
            'assessment' => new AiAssessmentResource($assessment),
            'messages' => AiMessageResource::collection($assessment->messages()->with(['author', 'assessment'])->oldest('id')->get()),
            'consultation' => new ConsultationResource($consultation->refresh()),
        ];
    }
}
