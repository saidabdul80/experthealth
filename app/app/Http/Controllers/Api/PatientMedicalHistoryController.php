<?php

namespace App\Http\Controllers\Api;

use App\Enums\HistoryType;
use App\Http\Controllers\Controller;
use App\Http\Resources\MedicalHistoryResource;
use App\Models\Patient;
use App\Models\PatientMedicalHistory;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class PatientMedicalHistoryController extends Controller
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function index(Patient $patient): AnonymousResourceCollection
    {
        Gate::authorize('view', $patient);

        return MedicalHistoryResource::collection($patient->medicalHistories()->orderBy('type')->orderBy('id')->get());
    }

    public function store(Request $request, Patient $patient): MedicalHistoryResource
    {
        Gate::authorize('update', $patient);

        $history = $patient->medicalHistories()->create($this->validated($request));
        $this->audit->record($request->user(), 'medical_history.created', $history, ['patient_id' => $patient->id]);

        return new MedicalHistoryResource($history);
    }

    public function update(Request $request, Patient $patient, PatientMedicalHistory $medicalHistory): MedicalHistoryResource
    {
        Gate::authorize('update', $patient);

        $medicalHistory->update($this->validated($request));
        $this->audit->record($request->user(), 'medical_history.updated', $medicalHistory, ['patient_id' => $patient->id]);

        return new MedicalHistoryResource($medicalHistory);
    }

    public function destroy(Request $request, Patient $patient, PatientMedicalHistory $medicalHistory): Response
    {
        Gate::authorize('update', $patient);

        $this->audit->record($request->user(), 'medical_history.deleted', $medicalHistory, ['patient_id' => $patient->id]);
        $medicalHistory->delete();

        return response()->noContent();
    }

    /**
     * @return array{type: string, description: string}
     */
    private function validated(Request $request): array
    {
        /** @var array{type: string, description: string} */
        return $request->validate([
            'type' => ['required', Rule::enum(HistoryType::class)],
            'description' => ['required', 'string', 'max:500'],
        ]);
    }
}
