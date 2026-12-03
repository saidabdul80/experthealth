<?php

namespace App\Http\Controllers\Api\Admin;

use App\Enums\RuleStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\RuleResource;
use App\Models\DiagnosisRule;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * draft or demo -> in review -> approved -> active -> inactive
 */
class RuleWorkflowController extends Controller
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function submit(Request $request, DiagnosisRule $rule): RuleResource
    {
        Gate::authorize('update', $rule);

        return $this->transition($request->user(), $rule, [RuleStatus::Draft, RuleStatus::Demo], 'rule.submitted', [
            'status' => RuleStatus::InReview,
            'review_notes' => null,
        ]);
    }

    public function review(Request $request, DiagnosisRule $rule): RuleResource
    {
        Gate::authorize('review', $rule);

        $data = $request->validate([
            'decision' => ['required', Rule::in(['approve', 'reject'])],
            'notes' => ['nullable', 'required_if:decision,reject', 'string', 'max:1000'],
        ]);
        $approved = $data['decision'] === 'approve';

        return $this->transition($request->user(), $rule, [RuleStatus::InReview], $approved ? 'rule.approved' : 'rule.rejected', [
            'status' => $approved ? RuleStatus::Approved : RuleStatus::Draft,
            'review_notes' => $data['notes'] ?? null,
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]);
    }

    /**
     * Only one version of a rule is live at a time.
     */
    public function activate(Request $request, DiagnosisRule $rule): RuleResource
    {
        Gate::authorize('update', $rule);

        return DB::transaction(function () use ($request, $rule): RuleResource {
            $resource = $this->transition($request->user(), $rule, [RuleStatus::Approved, RuleStatus::Inactive], 'rule.activated', [
                'status' => RuleStatus::Active,
            ]);

            abort_if($rule->reviewed_by === null, 409, 'A rule must be approved by a clinical reviewer first.');

            DiagnosisRule::query()
                ->where('rule_key', $rule->rule_key)
                ->whereKeyNot($rule->id)
                ->whereIn('status', [RuleStatus::Active, RuleStatus::Demo])
                ->update(['status' => RuleStatus::Inactive]);

            return $resource;
        });
    }

    public function deactivate(Request $request, DiagnosisRule $rule): RuleResource
    {
        Gate::authorize('update', $rule);

        return $this->transition($request->user(), $rule, [RuleStatus::Active, RuleStatus::Demo], 'rule.deactivated', [
            'status' => RuleStatus::Inactive,
        ]);
    }

    public function newVersion(Request $request, DiagnosisRule $rule): JsonResponse
    {
        Gate::authorize('update', $rule);

        $version = DB::transaction(function () use ($request, $rule): DiagnosisRule {
            $latest = (int) DiagnosisRule::query()->where('rule_key', $rule->rule_key)->lockForUpdate()->max('version');

            return DiagnosisRule::create([
                ...$rule->only(['disease_id', 'rule_key', 'category', 'name', 'conditions', 'output', 'priority', 'source_reference']),
                'version' => $latest + 1,
                'status' => RuleStatus::Draft,
                'created_by' => $request->user()->id,
            ]);
        });

        $this->audit->record($request->user(), 'rule.version_created', $version, ['rule_key' => $version->rule_key, 'version' => $version->version]);

        return (new RuleResource($version->load(['disease', 'creator', 'reviewer'])))->response()->setStatusCode(201);
    }

    /**
     * @param  list<RuleStatus>  $from
     * @param  array<string, mixed>  $changes
     */
    private function transition(User $actor, DiagnosisRule $rule, array $from, string $action, array $changes): RuleResource
    {
        DB::transaction(function () use ($rule, $from, $changes): void {
            $locked = DiagnosisRule::query()->lockForUpdate()->findOrFail($rule->id);
            abort_unless(in_array($locked->status, $from, true), 409, "This is not possible while the rule is {$locked->status->label()}.");
            $locked->update($changes);
        });

        $rule->refresh();
        $this->audit->record($actor, $action, $rule, ['rule_key' => $rule->rule_key, 'version' => $rule->version]);

        return new RuleResource($rule->load(['disease', 'creator', 'reviewer']));
    }
}
