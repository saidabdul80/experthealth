<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\DiseaseResource;
use App\Models\Disease;
use App\Services\AuditLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class DiseaseController extends Controller
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = $request->validate(['search' => ['nullable', 'string', 'max:100']]);
        $search = trim((string) ($filters['search'] ?? ''));

        return DiseaseResource::collection(Disease::query()
            ->when($search !== '', fn (Builder $query): Builder => $query->whereAny(['name', 'code'], 'like', '%'.addcslashes($search, '%_\\').'%'))
            ->with('diseaseSymptoms.symptom')
            ->withCount('rules')
            ->orderBy('name')
            ->orderBy('id')
            ->paginate(15)
            ->withQueryString());
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validated($request);
        $disease = DB::transaction(function () use ($data): Disease {
            $disease = Disease::create(Arr::except($data, 'symptoms'));
            $this->syncSymptoms($disease, $data['symptoms']);

            return $disease;
        });

        $this->audit->record($request->user(), 'disease.created', $disease);

        return (new DiseaseResource($disease->load('diseaseSymptoms.symptom')))->response()->setStatusCode(201);
    }

    public function show(Disease $disease): DiseaseResource
    {
        return new DiseaseResource($disease->load('diseaseSymptoms.symptom'));
    }

    public function update(Request $request, Disease $disease): DiseaseResource
    {
        $data = $this->validated($request, $disease);
        DB::transaction(function () use ($data, $disease): void {
            $disease->update(Arr::except($data, 'symptoms'));
            $this->syncSymptoms($disease, $data['symptoms']);
        });
        $this->audit->record($request->user(), 'disease.updated', $disease);

        return new DiseaseResource($disease->load('diseaseSymptoms.symptom'));
    }

    /**
     * Entries are deactivated, never deleted, because records refer to them.
     */
    public function destroy(Request $request, Disease $disease): DiseaseResource
    {
        $disease->update(['active' => false]);
        $this->audit->record($request->user(), 'disease.deactivated', $disease);

        return new DiseaseResource($disease->load('diseaseSymptoms.symptom'));
    }

    /**
     * @param  list<array{symptom_id: int, relationship: string}>  $symptoms
     */
    private function syncSymptoms(Disease $disease, array $symptoms): void
    {
        $disease->symptoms()->sync(collect($symptoms)->mapWithKeys(fn (array $link): array => [
            $link['symptom_id'] => ['relationship' => $link['relationship']],
        ])->all());
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?Disease $disease = null): array
    {
        return $request->validate([
            // Rules refer to entries by code, so a code never changes once created.
            'code' => $disease === null
                ? ['required', 'string', 'max:64', 'regex:/^[a-z0-9_]+$/', Rule::unique('diseases', 'code')]
                : ['prohibited'],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'active' => ['required', 'boolean'],
            'symptoms' => ['present', 'array', 'max:60'],
            'symptoms.*.symptom_id' => ['required', 'integer', 'distinct', Rule::exists('symptoms', 'id')],
            'symptoms.*.relationship' => ['required', Rule::in(['supporting', 'common', 'danger_sign'])],
        ]);
    }
}
