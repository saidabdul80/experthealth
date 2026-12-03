<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\SymptomResource;
use App\Models\Symptom;
use App\Services\AuditLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

class SymptomController extends Controller
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = $request->validate(['search' => ['nullable', 'string', 'max:100']]);
        $search = trim((string) ($filters['search'] ?? ''));

        return SymptomResource::collection(Symptom::query()
            ->when($search !== '', fn (Builder $query): Builder => $query->whereAny(['name', 'code'], 'like', '%'.addcslashes($search, '%_\\').'%'))
            ->orderBy('name')
            ->orderBy('id')
            ->paginate(15)
            ->withQueryString());
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validated($request);
        $symptom = Symptom::create($data);

        $this->audit->record($request->user(), 'symptom.created', $symptom);

        return (new SymptomResource($symptom))->response()->setStatusCode(201);
    }

    public function show(Symptom $symptom): SymptomResource
    {
        return new SymptomResource($symptom);
    }

    public function update(Request $request, Symptom $symptom): SymptomResource
    {
        $data = $this->validated($request, $symptom);
        $symptom->update($data);
        $this->audit->record($request->user(), 'symptom.updated', $symptom);

        return new SymptomResource($symptom);
    }

    /**
     * Entries are deactivated, never deleted, because records refer to them.
     */
    public function destroy(Request $request, Symptom $symptom): SymptomResource
    {
        $symptom->update(['active' => false]);
        $this->audit->record($request->user(), 'symptom.deactivated', $symptom);

        return new SymptomResource($symptom);
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?Symptom $symptom = null): array
    {
        return $request->validate([
            // Rules refer to entries by code, so a code never changes once created.
            'code' => $symptom === null
                ? ['required', 'string', 'max:64', 'regex:/^[a-z0-9_]+$/', Rule::unique('symptoms', 'code')]
                : ['prohibited'],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'active' => ['required', 'boolean'],
        ]);
    }
}
