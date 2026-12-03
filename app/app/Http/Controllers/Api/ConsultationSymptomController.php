<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\SyncSymptomsRequest;
use App\Http\Resources\ConsultationResource;
use App\Models\Consultation;
use App\Services\AuditLogger;
use App\Services\ConsultationRecorder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class ConsultationSymptomController extends Controller
{
    public function update(SyncSymptomsRequest $request, Consultation $consultation, ConsultationRecorder $recorder, AuditLogger $audit): ConsultationResource
    {
        Gate::authorize('update', $consultation);

        $symptoms = $request->validated('symptoms');
        DB::transaction(fn () => $recorder->syncSymptoms($consultation, $symptoms));
        $audit->record($request->user(), 'symptoms.recorded', $consultation, ['count' => count($symptoms)]);

        return new ConsultationResource($consultation->refresh());
    }
}
