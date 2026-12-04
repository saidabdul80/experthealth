<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AiAssessment;
use App\Models\Consultation;
use App\Services\AI\DiagnosisAssistantService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

class ConsultationAssessmentController extends Controller
{
    /**
     * Reassess the current findings without a new staff message.
     */
    public function store(Request $request, Consultation $consultation, DiagnosisAssistantService $assistant): Response
    {
        Gate::authorize('update', $consultation);

        $request->merge(['idempotency_key' => $request->header('Idempotency-Key')]);
        $data = $request->validate([
            'idempotency_key' => ['required', 'string', 'min:8', 'max:64', 'regex:/^[A-Za-z0-9_-]+$/'],
        ]);

        return AssessmentResponse::make($request, $consultation, fn (?Closure $onReply): AiAssessment => $assistant
            ->assess($consultation, $request->user(), $data['idempotency_key'], onReply: $onReply));
    }
}
