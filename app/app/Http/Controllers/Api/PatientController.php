<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\PatientRequest;
use App\Http\Resources\PatientResource;
use App\Models\Patient;
use App\Services\AuditLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class PatientController extends Controller
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Patient::class);

        $filters = $request->validate(['search' => ['nullable', 'string', 'max:100']]);
        $search = trim((string) ($filters['search'] ?? ''));

        return PatientResource::collection(Patient::query()
            ->where('facility_id', $request->user()->facility_id)
            ->when($search !== '', fn (Builder $query): Builder => $query->whereAny(
                ['name', 'patient_number', 'phone'],
                'like',
                '%'.addcslashes($search, '%_\\').'%',
            ))
            ->withCount('consultations')
            ->withMax('consultations', 'created_at')
            ->latest('id')
            ->paginate(12)
            ->withQueryString());
    }

    public function store(PatientRequest $request): PatientResource
    {
        Gate::authorize('create', Patient::class);

        $patient = Patient::create([
            ...$request->validated(),
            'facility_id' => $request->user()->facility_id,
        ]);

        $this->audit->record($request->user(), 'patient.created', $patient);

        return new PatientResource($patient);
    }

    public function show(Request $request, Patient $patient): PatientResource
    {
        Gate::authorize('view', $patient);
        $this->audit->record($request->user(), 'patient.viewed', $patient);

        return new PatientResource($patient->load('medicalHistories')->loadCount('consultations'));
    }

    public function update(PatientRequest $request, Patient $patient): PatientResource
    {
        Gate::authorize('update', $patient);

        $patient->update($request->validated());
        $this->audit->record($request->user(), 'patient.updated', $patient, [
            'fields' => array_values(array_diff(array_keys($patient->getChanges()), ['updated_at'])),
        ]);

        return new PatientResource($patient->load('medicalHistories'));
    }

    public function destroy(Request $request, Patient $patient): Response
    {
        Gate::authorize('delete', $patient);

        $this->audit->record($request->user(), 'patient.deleted', $patient);
        $patient->delete();

        return response()->noContent();
    }
}
