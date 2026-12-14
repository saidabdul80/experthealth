<?php

namespace App\Http\Controllers\Api;

use App\Http\Resources\AiAssessmentResource;
use App\Http\Resources\AiMessageResource;
use App\Http\Resources\ConsultationResource;
use App\Http\Streaming\EventStream;
use App\Models\AiAssessment;
use App\Models\Consultation;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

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
        return EventStream::response(function (Closure $emit) use ($consultation, $assess): void {
            $assessment = $assess(fn (string $text) => $emit('reply', ['text' => $text]));

            $emit('done', ['data' => self::payload($consultation, $assessment)]);
        }, EventStream::httpFailures());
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
