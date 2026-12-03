<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\InvestigationResultRequest;
use App\Http\Resources\ConsultationResource;
use App\Models\Consultation;
use App\Models\ConsultationInvestigation;
use App\Services\AuditLogger;
use App\Services\ConsultationRecorder;
use Illuminate\Support\Facades\Gate;

class ConsultationInvestigationController extends Controller
{
    public function __construct(
        private readonly ConsultationRecorder $recorder,
        private readonly AuditLogger $audit,
    ) {}

    public function store(InvestigationResultRequest $request, Consultation $consultation): ConsultationResource
    {
        Gate::authorize('update', $consultation);

        $record = $this->recorder->recordInvestigation($consultation, $request->user(), $request->validated());
        $this->audit->record($request->user(), 'investigation.created', $record, ['consultation_id' => $consultation->id]);

        return new ConsultationResource($consultation->refresh());
    }

    public function update(InvestigationResultRequest $request, Consultation $consultation, ConsultationInvestigation $investigation): ConsultationResource
    {
        Gate::authorize('update', $consultation);

        $this->recorder->recordInvestigation($consultation, $request->user(), $request->validated(), $investigation);
        $this->audit->record($request->user(), 'investigation.updated', $investigation, [
            'consultation_id' => $consultation->id,
            'status' => $investigation->status->value,
        ]);

        return new ConsultationResource($consultation->refresh());
    }
}
