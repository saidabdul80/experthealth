<?php

namespace App\Http\Controllers\Api\Admin;

use App\Enums\RuleCategory;
use App\Enums\RuleStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\RuleRequest;
use App\Http\Resources\RuleResource;
use App\Models\DiagnosisRule;
use App\Services\AuditLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class RuleController extends Controller
{
    private const array RELATIONS = ['disease', 'creator', 'reviewer'];

    public function __construct(private readonly AuditLogger $audit) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', DiagnosisRule::class);

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::enum(RuleStatus::class)],
            'category' => ['nullable', Rule::enum(RuleCategory::class)],
        ]);
        $search = trim((string) ($filters['search'] ?? ''));

        return RuleResource::collection(DiagnosisRule::query()
            ->with(self::RELATIONS)
            ->when($filters['status'] ?? null, fn (Builder $query, string $status): Builder => $query->where('status', $status))
            ->when($filters['category'] ?? null, fn (Builder $query, string $category): Builder => $query->where('category', $category))
            ->when($search !== '', fn (Builder $query): Builder => $query->whereAny(['name', 'rule_key'], 'like', '%'.addcslashes($search, '%_\\').'%'))
            ->orderBy('priority')
            ->orderBy('rule_key')
            ->orderByDesc('version')
            ->paginate(15)
            ->withQueryString());
    }

    public function store(RuleRequest $request): JsonResponse
    {
        Gate::authorize('create', DiagnosisRule::class);

        $rule = DiagnosisRule::create([
            ...$request->validated(),
            'version' => 1,
            'status' => RuleStatus::Draft,
            'created_by' => $request->user()->id,
        ]);

        $this->audit->record($request->user(), 'rule.created', $rule, ['rule_key' => $rule->rule_key, 'version' => 1]);

        return (new RuleResource($rule->load(self::RELATIONS)))->response()->setStatusCode(201);
    }

    public function show(DiagnosisRule $rule): RuleResource
    {
        Gate::authorize('view', $rule);

        return new RuleResource($rule->load(self::RELATIONS));
    }

    public function update(RuleRequest $request, DiagnosisRule $rule): RuleResource
    {
        Gate::authorize('update', $rule);
        abort_unless($rule->status->isEditable(), 409, 'Create a new version to change a reviewed rule.');

        // Seeded rules have no author. Whoever edits one becomes its author, so
        // that person cannot also be the reviewer.
        $rule->update([...Arr::except($request->validated(), 'rule_key'), 'created_by' => $request->user()->id]);
        $this->audit->record($request->user(), 'rule.updated', $rule, ['rule_key' => $rule->rule_key, 'version' => $rule->version]);

        return new RuleResource($rule->load(self::RELATIONS));
    }

    public function destroy(Request $request, DiagnosisRule $rule): Response
    {
        Gate::authorize('update', $rule);
        abort_unless($rule->status === RuleStatus::Draft, 409, 'Only a draft can be deleted. Deactivate the rule instead.');

        $this->audit->record($request->user(), 'rule.deleted', $rule, ['rule_key' => $rule->rule_key, 'version' => $rule->version]);
        $rule->delete();

        return response()->noContent();
    }
}
