<?php

namespace App\Http\Controllers\Api;

use App\Http\Resources\AiAssessmentResource;
use App\Http\Resources\AiMessageResource;
use App\Http\Resources\ConsultationResource;
use App\Models\AiAssessment;
use App\Models\Consultation;
use Illuminate\Http\JsonResponse;

/**
 * Shared reply for messages and reassessments. A failed AI step is still a
 * successful request: the rule results and alerts in it remain usable.
 */
final class AssessmentResponse
{
    public static function make(Consultation $consultation, AiAssessment $assessment): JsonResponse
    {
        return response()->json(['data' => [
            'assessment' => new AiAssessmentResource($assessment),
            'messages' => AiMessageResource::collection($assessment->messages()->with(['author', 'assessment'])->oldest('id')->get()),
            'consultation' => new ConsultationResource($consultation->refresh()),
        ]], 201);
    }
}
