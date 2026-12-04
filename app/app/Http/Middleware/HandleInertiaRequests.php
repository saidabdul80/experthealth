<?php

namespace App\Http\Middleware;

use App\Enums\AssessmentStatus;
use App\Enums\ConsultationAction;
use App\Enums\ConsultationStatus;
use App\Enums\HistoryType;
use App\Enums\KnowledgeStatus;
use App\Enums\RuleCategory;
use App\Enums\RuleStatus;
use App\Enums\Severity;
use App\Enums\Sex;
use App\Enums\Urgency;
use App\Enums\UserRole;
use App\Http\Resources\UserResource;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'assistant' => [
                'name' => config('assistant.name'),
                'short_name' => config('assistant.short_name'),
                'max_message_characters' => (int) config('assistant.limits.message_characters'),
            ],
            'setting' => config('assistant.setting'),
            'options' => fn (): array => $user === null ? [] : $this->options(),
            'auth' => [
                'user' => $user === null ? null : (new UserResource($user->loadMissing('facility')))->resolve($request),
            ],
        ];
    }

    /**
     * Choices offered in forms and filters. The enums are their only source.
     *
     * @return array<string, list<array{value: string, label: string}>>
     */
    private function options(): array
    {
        return [
            'assessment_statuses' => $this->choices(AssessmentStatus::cases()),
            'consultation_actions' => $this->choices(ConsultationAction::cases()),
            'consultation_statuses' => $this->choices(ConsultationStatus::cases()),
            'history_types' => $this->choices(HistoryType::cases()),
            'knowledge_statuses' => $this->choices(KnowledgeStatus::cases()),
            'roles' => $this->choices(UserRole::cases()),
            'rule_categories' => $this->choices(RuleCategory::cases()),
            'rule_statuses' => $this->choices(RuleStatus::cases()),
            'severities' => $this->choices(Severity::cases()),
            'sexes' => $this->choices(Sex::cases()),
            'urgencies' => $this->choices(Urgency::cases()),
        ];
    }

    /**
     * @param  list<AssessmentStatus|ConsultationAction|ConsultationStatus|HistoryType|KnowledgeStatus|RuleCategory|RuleStatus|Severity|Sex|Urgency|UserRole>  $cases
     * @return list<array{value: string, label: string}>
     */
    private function choices(array $cases): array
    {
        return array_map(fn (AssessmentStatus|ConsultationAction|ConsultationStatus|HistoryType|KnowledgeStatus|RuleCategory|RuleStatus|Severity|Sex|Urgency|UserRole $case): array => ['value' => $case->value, 'label' => $case->label()], $cases);
    }
}
