<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\AiMessageResource;
use App\Models\AiAssessment;
use App\Models\AiMessage;
use App\Models\Consultation;
use App\Services\AI\DiagnosisAssistantService;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

class ConsultationMessageController extends Controller
{
    public function index(Consultation $consultation): AnonymousResourceCollection
    {
        Gate::authorize('view', $consultation);

        return AiMessageResource::collection(AiMessage::query()
            ->whereHas('conversation', fn (Builder $query): Builder => $query->where('consultation_id', $consultation->id))
            ->with(['author', 'assessment'])
            ->oldest('id')
            ->limit((int) config('assistant.limits.loaded_messages'))
            ->get());
    }

    public function store(Request $request, Consultation $consultation, DiagnosisAssistantService $assistant): Response
    {
        Gate::authorize('update', $consultation);

        $request->merge(['idempotency_key' => $request->header('Idempotency-Key')]);
        $data = $request->validate([
            'content' => ['required', 'string', 'max:'.config('assistant.limits.message_characters')],
            'idempotency_key' => ['required', 'string', 'min:8', 'max:64', 'regex:/^[A-Za-z0-9_-]+$/'],
        ]);

        return AssessmentResponse::make($request, $consultation, fn (?Closure $onReply): AiAssessment => $assistant
            ->assess($consultation, $request->user(), $data['idempotency_key'], trim($data['content']), $onReply));
    }
}
