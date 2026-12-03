<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ConsultationResource;
use App\Models\Consultation;
use App\Services\AuditLogger;
use App\Services\ConsultationSignOff;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ConsultationCompletionController extends Controller
{
    public function store(Request $request, Consultation $consultation, ConsultationSignOff $signOff, AuditLogger $audit): ConsultationResource
    {
        Gate::authorize('signOff', $consultation);

        $signOff->complete($consultation);
        $audit->record($request->user(), 'consultation.completed', $consultation);

        return new ConsultationResource($consultation->refresh());
    }
}
