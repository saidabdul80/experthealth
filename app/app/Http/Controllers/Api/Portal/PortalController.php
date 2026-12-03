<?php

namespace App\Http\Controllers\Api\Portal;

use App\Enums\ConsultationStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\PortalConsultationResource;
use App\Models\Consultation;
use App\Models\Patient;
use App\Services\AuditLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

/**
 * Read-only view for patients: their own profile and released summaries.
 */
class PortalController extends Controller
{
    public function me(Request $request): JsonResponse
    {
        $patient = $this->patient($request)->load('facility');

        return response()->json(['data' => [
            'name' => $patient->name,
            'patient_number' => $patient->patient_number,
            'date_of_birth' => $patient->date_of_birth->toDateString(),
            'sex' => $patient->sex->value,
            'phone' => $patient->phone,
            'address' => $patient->address,
            'facility' => $patient->facility->name,
        ]]);
    }

    public function index(Request $request): AnonymousResourceCollection
    {
        return PortalConsultationResource::collection(Consultation::query()
            ->where('patient_id', $this->patient($request)->id)
            ->where('status', ConsultationStatus::Completed)
            ->whereHas('currentDiagnosis', fn (Builder $query): Builder => $query->whereNotNull('released_at'))
            ->with(['facility', 'currentDiagnosis.reviewer'])
            ->latest('completed_at')
            ->latest('id')
            ->paginate(10));
    }

    public function show(Request $request, Consultation $consultation, AuditLogger $audit): PortalConsultationResource
    {
        Gate::authorize('viewReleased', $consultation);
        $audit->record($request->user(), 'portal.consultation_viewed', $consultation);

        return new PortalConsultationResource($consultation->load(['facility', 'currentDiagnosis.reviewer']));
    }

    private function patient(Request $request): Patient
    {
        return Patient::query()->whereBelongsTo($request->user())->firstOrFail();
    }
}
