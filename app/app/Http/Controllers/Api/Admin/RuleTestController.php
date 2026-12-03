<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\DiagnosisRule;
use App\Services\Clinical\ClinicalFacts;
use App\Services\Clinical\ConditionEvaluator;
use App\Services\Clinical\EvidencePresenter;
use App\Services\Clinical\RuleConditionValidator;
use App\Services\Clinical\RuleFieldCatalogue;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class RuleTestController extends Controller
{
    public function __construct(private readonly RuleFieldCatalogue $catalogue) {}

    public function fields(): JsonResponse
    {
        Gate::authorize('viewAny', DiagnosisRule::class);

        return response()->json(['data' => array_values($this->catalogue->all())]);
    }

    /**
     * Runs unsaved conditions against sample findings. Nothing is stored.
     */
    public function store(Request $request, RuleConditionValidator $validator, ConditionEvaluator $evaluator, EvidencePresenter $presenter): JsonResponse
    {
        Gate::authorize('viewAny', DiagnosisRule::class);

        $data = $request->validate([
            'conditions' => ['required', 'array'],
            'facts' => ['present', 'array', 'max:60'],
        ]);

        $errors = $validator->errors($data['conditions']);

        if ($errors !== []) {
            throw ValidationException::withMessages(['conditions' => $errors]);
        }

        // Keys contain dots, so validated() would nest them: read the raw map.
        $facts = Arr::only((array) $request->json('facts', []), array_keys($this->catalogue->all()));
        $result = $evaluator->evaluate($data['conditions'], ClinicalFacts::fromArray($facts));

        return response()->json(['data' => [
            'truth' => $result->truth->value,
            'supporting' => $presenter->phrases($result->supporting),
            'contradicting' => $presenter->phrases($result->contradicting),
            'missing' => $presenter->phrases($result->missing),
        ]]);
    }
}
