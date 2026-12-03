<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreVitalSignsRequest;
use App\Http\Resources\ConsultationResource;
use App\Models\Consultation;
use App\Services\AuditLogger;
use App\Services\ConsultationRecorder;
use Illuminate\Support\Facades\Gate;

class ConsultationVitalsController extends Controller
{
    public function store(StoreVitalSignsRequest $request, Consultation $consultation, ConsultationRecorder $recorder, AuditLogger $audit): ConsultationResource
    {
        Gate::authorize('update', $consultation);

        $recorder->recordVitals($consultation, $request->user(), $request->validated());
        $audit->record($request->user(), 'vitals.recorded', $consultation);

        return new ConsultationResource($consultation->refresh());
    }
}
