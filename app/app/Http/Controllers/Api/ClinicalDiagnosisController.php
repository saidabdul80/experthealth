<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ClinicalDiagnosisRequest;
use App\Http\Resources\ConsultationResource;
use App\Models\Consultation;
use App\Services\AuditLogger;
use App\Services\ConsultationSignOff;
use Illuminate\Support\Facades\Gate;

class ClinicalDiagnosisController extends Controller
{
    /**
     * Records the clinician's decision. It can be revised until completion.
     */
    public function store(ClinicalDiagnosisRequest $request, Consultation $consultation, ConsultationSignOff $signOff, AuditLogger $audit): ConsultationResource
    {
        Gate::authorize('signOff', $consultation);

        $diagnosis = $signOff->record($consultation, $request->user(), $request->validated());
        $audit->record($request->user(), 'clinical_diagnosis.recorded', $diagnosis, [
            'consultation_id' => $consultation->id,
            'review_decision' => $diagnosis->review_decision->value,
        ]);

        return new ConsultationResource($consultation->refresh());
    }
}
