<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Consultation;
use App\Services\AI\DiagnosisAssistantService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ConsultationAssessmentController extends Controller
{
    /**
     * Reassess the current findings without a new staff message.
     */
    public function store(Request $request, Consultation $consultation, DiagnosisAssistantService $assistant): JsonResponse
    {
        Gate::authorize('update', $consultation);

        $request->merge(['idempotency_key' => $request->header('Idempotency-Key')]);
        $data = $request->validate([
            'idempotency_key' => ['required', 'string', 'min:8', 'max:64', 'regex:/^[A-Za-z0-9_-]+$/'],
        ]);

        return AssessmentResponse::make(
            $consultation,
            $assistant->assess($consultation, $request->user(), $data['idempotency_key']),
        );
    }
}
