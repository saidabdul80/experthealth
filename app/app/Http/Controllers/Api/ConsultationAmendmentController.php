<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ClinicalDiagnosisRequest;
use App\Http\Resources\ConsultationResource;
use App\Models\Consultation;
use App\Services\AuditLogger;
use App\Services\ConsultationSignOff;
use Illuminate\Support\Facades\Gate;

class ConsultationAmendmentController extends Controller
{
    /**
     * The earlier decision is kept. The amended one must be released again.
     */
    public function store(ClinicalDiagnosisRequest $request, Consultation $consultation, ConsultationSignOff $signOff, AuditLogger $audit): ConsultationResource
    {
        Gate::authorize('amend', $consultation);

        $reason = $request->validate(['amendment_reason' => ['required', 'string', 'min:5', 'max:1000']])['amendment_reason'];
        $amendment = $signOff->amend($consultation, $request->user(), $request->validated(), $reason);

        $audit->record($request->user(), 'consultation.amended', $consultation, [
            'clinical_diagnosis_id' => $amendment->id,
            'amends_id' => $amendment->amends_id,
        ]);

        return new ConsultationResource($consultation->refresh());
    }
}
