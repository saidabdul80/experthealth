<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\FacilityResource;
use App\Models\HealthFacility;
use App\Services\AuditLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

class FacilityController extends Controller
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'per_page' => ['nullable', 'integer', 'between:1,200'],
        ]);
        $search = trim((string) ($filters['search'] ?? ''));

        $query = HealthFacility::query();
        if (! $request->user()->isAdministrator()) {
            $query->whereKey($request->user()->facility_id);
        }

        return FacilityResource::collection($query
            ->when($search !== '', fn (Builder $query): Builder => $query->whereAny(['name', 'lga'], 'like', '%'.addcslashes($search, '%_\\').'%'))
            ->withCount(['staff', 'patients'])
            ->orderBy('name')
            ->orderBy('id')
            ->paginate((int) ($filters['per_page'] ?? 15))
            ->withQueryString());
    }

    public function store(Request $request): JsonResponse
    {
        abort_unless($request->user()->isAdministrator(), 403);
        $data = $this->validated($request);
        $facility = HealthFacility::create($data);

        $this->audit->record($request->user(), 'facility.created', $facility);

        return (new FacilityResource($facility))->response()->setStatusCode(201);
    }

    public function show(Request $request, HealthFacility $facility): FacilityResource
    {
        abort_unless($request->user()->canManageFacility($facility->id), 403);

        return new FacilityResource($facility);
    }

    public function update(Request $request, HealthFacility $facility): FacilityResource
    {
        abort_unless($request->user()->canManageFacility($facility->id), 403);
        $data = $this->validated($request, $facility);
        $facility->update($data);
        $this->audit->record($request->user(), 'facility.updated', $facility);

        return new FacilityResource($facility);
    }

    /**
     * Entries are deactivated, never deleted, because records refer to them.
     */
    public function destroy(Request $request, HealthFacility $facility): FacilityResource
    {
        abort_unless($request->user()->isAdministrator(), 403);
        $facility->update(['active' => false]);
        $this->audit->record($request->user(), 'facility.deactivated', $facility);

        return new FacilityResource($facility);
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?HealthFacility $facility = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('health_facilities', 'name')->where('lga', $request->input('lga'))->ignore($facility)],
            'lga' => ['required', 'string', 'max:120'],
            'address' => ['nullable', 'string', 'max:255'],
            'active' => ['required', 'boolean'],
        ]);
    }
}
