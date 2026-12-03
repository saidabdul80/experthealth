<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ConsultationResource;
use App\Models\Consultation;
use App\Services\AuditLogger;
use App\Services\ConsultationSignOff;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ConsultationReleaseController extends Controller
{
    public function store(Request $request, Consultation $consultation, ConsultationSignOff $signOff, AuditLogger $audit): ConsultationResource
    {
        Gate::authorize('release', $consultation);

        $diagnosis = $signOff->release($consultation, $request->user());
        $audit->record($request->user(), 'consultation.released', $consultation, ['clinical_diagnosis_id' => $diagnosis->id]);

        return new ConsultationResource($consultation->refresh());
    }
}
