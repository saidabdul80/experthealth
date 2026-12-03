<?php

namespace App\Http\Controllers\Api;

use App\Enums\ConsultationStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreConsultationRequest;
use App\Http\Resources\ConsultationListResource;
use App\Models\Patient;
use App\Services\AuditLogger;
use App\Services\ConsultationRecorder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class PatientConsultationController extends Controller
{
    public function index(Patient $patient): AnonymousResourceCollection
    {
        Gate::authorize('view', $patient);

        return ConsultationListResource::collection($patient->consultations()
            ->with(['staff', 'latestAssessment', 'currentDiagnosis'])
            ->latest('id')
            ->paginate(10));
    }

    public function store(StoreConsultationRequest $request, Patient $patient, ConsultationRecorder $recorder, AuditLogger $audit): JsonResponse
    {
        Gate::authorize('update', $patient);

        $user = $request->user();
        $data = $request->validated();

        $consultation = DB::transaction(function () use ($patient, $user, $data, $recorder) {
            $consultation = $patient->consultations()->create([
                'facility_id' => $patient->facility_id,
                'staff_id' => $user->id,
                'chief_complaint' => $data['chief_complaint'],
                'history' => $data['history'] ?? null,
                'examination_notes' => $data['examination_notes'] ?? null,
                'status' => ConsultationStatus::Draft,
            ]);

            $recorder->syncSymptoms($consultation, $data['symptoms'] ?? []);
            $recorder->recordVitals($consultation, $user, $data['vitals'] ?? []);

            return $consultation;
        });

        $audit->record($user, 'consultation.created', $consultation, ['patient_id' => $patient->id]);

        return (new ConsultationListResource($consultation))->response()->setStatusCode(201);
    }
}
