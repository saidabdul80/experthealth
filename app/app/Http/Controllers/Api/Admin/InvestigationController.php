<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\InvestigationResource;
use App\Models\Investigation;
use App\Services\AuditLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

class InvestigationController extends Controller
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = $request->validate(['search' => ['nullable', 'string', 'max:100']]);
        $search = trim((string) ($filters['search'] ?? ''));

        return InvestigationResource::collection(Investigation::query()
            ->when($search !== '', fn (Builder $query): Builder => $query->whereAny(['name', 'code'], 'like', '%'.addcslashes($search, '%_\\').'%'))
            ->orderBy('name')
            ->orderBy('id')
            ->paginate(15)
            ->withQueryString());
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validated($request);
        $investigation = Investigation::create($data);

        $this->audit->record($request->user(), 'investigation.created', $investigation);

        return (new InvestigationResource($investigation))->response()->setStatusCode(201);
    }

    public function show(Investigation $investigation): InvestigationResource
    {
        return new InvestigationResource($investigation);
    }

    public function update(Request $request, Investigation $investigation): InvestigationResource
    {
        $data = $this->validated($request, $investigation);
        $investigation->update($data);
        $this->audit->record($request->user(), 'investigation.updated', $investigation);

        return new InvestigationResource($investigation);
    }

    /**
     * Entries are deactivated, never deleted, because records refer to them.
     */
    public function destroy(Request $request, Investigation $investigation): InvestigationResource
    {
        $investigation->update(['active' => false]);
        $this->audit->record($request->user(), 'investigation.deactivated', $investigation);

        return new InvestigationResource($investigation);
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?Investigation $investigation = null): array
    {
        return $request->validate([
            // Rules refer to entries by code, so a code never changes once created.
            'code' => $investigation === null
                ? ['required', 'string', 'max:64', 'regex:/^[a-z0-9_]+$/', Rule::unique('investigations', 'code')]
                : ['prohibited'],
            'name' => ['required', 'string', 'max:255'],
            'default_unit' => ['nullable', 'string', 'max:32'],
            'default_reference_range' => ['nullable', 'string', 'max:64'],
            'active' => ['required', 'boolean'],
        ]);
    }
}
