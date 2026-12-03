<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\AiMessageResource;
use App\Models\AiMessage;
use App\Models\Consultation;
use App\Services\AI\DiagnosisAssistantService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class ConsultationMessageController extends Controller
{
    public function index(Consultation $consultation): AnonymousResourceCollection
    {
        Gate::authorize('view', $consultation);

        return AiMessageResource::collection(AiMessage::query()
            ->whereHas('conversation', fn (Builder $query): Builder => $query->where('consultation_id', $consultation->id))
            ->with(['author', 'assessment'])
            ->oldest('id')
            ->limit(200)
            ->get());
    }

    public function store(Request $request, Consultation $consultation, DiagnosisAssistantService $assistant): JsonResponse
    {
        Gate::authorize('update', $consultation);

        $request->merge(['idempotency_key' => $request->header('Idempotency-Key')]);
        $data = $request->validate([
            'content' => ['required', 'string', 'max:2000'],
            'idempotency_key' => ['required', 'string', 'min:8', 'max:64', 'regex:/^[A-Za-z0-9_-]+$/'],
        ]);

        $assessment = $assistant->assess($consultation, $request->user(), $data['idempotency_key'], trim($data['content']));

        return AssessmentResponse::make($consultation, $assessment);
    }
}
