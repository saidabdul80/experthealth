<?php

namespace App\Http\Controllers\Api;

use App\Enums\ConsultationStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateConsultationRequest;
use App\Http\Resources\ConsultationListResource;
use App\Http\Resources\ConsultationResource;
use App\Models\Consultation;
use App\Services\AuditLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class ConsultationController extends Controller
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Consultation::class);

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::enum(ConsultationStatus::class)],
            'mine' => ['nullable', 'boolean'],
        ]);
        $search = trim((string) ($filters['search'] ?? ''));

        return ConsultationListResource::collection(Consultation::query()
            ->where('facility_id', $request->user()->facility_id)
            ->when($filters['status'] ?? null, fn (Builder $query, string $status): Builder => $query->where('status', $status))
            ->when($request->boolean('mine'), fn (Builder $query): Builder => $query->where('staff_id', $request->user()->id))
            ->when($search !== '', fn (Builder $query): Builder => $query->whereHas('patient', fn (Builder $patient): Builder => $patient->whereAny(
                ['name', 'patient_number'],
                'like',
                '%'.addcslashes($search, '%_\\').'%',
            )))
            ->with(['patient', 'staff', 'latestAssessment', 'currentDiagnosis'])
            ->latest('id')
            ->paginate(12)
            ->withQueryString());
    }

    public function show(Request $request, Consultation $consultation): ConsultationResource
    {
        Gate::authorize('view', $consultation);
        $this->audit->record($request->user(), 'consultation.viewed', $consultation);

        return new ConsultationResource($consultation);
    }

    public function update(UpdateConsultationRequest $request, Consultation $consultation): ConsultationResource
    {
        Gate::authorize('update', $consultation);

        $consultation->update($request->validated());
        $this->audit->record($request->user(), 'consultation.updated', $consultation, [
            'fields' => array_values(array_diff(array_keys($consultation->getChanges()), ['updated_at'])),
            'status' => $consultation->status->value,
        ]);

        return new ConsultationResource($consultation);
    }
}
