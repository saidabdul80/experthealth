<?php

namespace App\Services\Evaluation;

use App\Enums\EvaluationMode;
use App\Enums\Urgency;
use App\Exceptions\AIServiceException;
use App\Services\AI\ClinicalReasoner;
use App\Services\AI\ReasoningOptions;
use App\Services\Clinical\ClinicalPicture;
use App\Services\Clinical\ClinicalPictureService;
use App\Services\Clinical\RuleEvaluation;
use App\Services\Clinical\SafetyAlert;
use Illuminate\Support\Collection;

/**
 * Runs a case through the same services the application uses.
 */
class CaseRunner
{
    public function __construct(
        private readonly ClinicalPictureService $pictures,
        private readonly ClinicalReasoner $reasoner,
    ) {}

    public function run(EvaluationCase $case, EvaluationMode $mode): CaseOutcome
    {
        $startedAt = hrtime(true);
        $picture = $this->pictures->for($case->consultation);
        $ruleLatencyMs = (hrtime(true) - $startedAt) / 1_000_000;

        return $mode->usesAi()
            ? $this->runAi($case, $mode, $picture)
            : $this->runRules($case, $picture, $ruleLatencyMs);
    }

    private function runRules(EvaluationCase $case, ClinicalPicture $picture, float $latencyMs): CaseOutcome
    {
        $matched = $picture->evaluations->filter(fn (RuleEvaluation $evaluation): bool => $evaluation->matched());
        $considerations = fn (RuleEvaluation $evaluation): int => count($evaluation->rule->output['considerations'] ?? []);

        return new CaseOutcome(
            $case,
            EvaluationMode::Rules,
            $this->ruleConditions($picture),
            $picture->urgency,
            $case->missedRedFlags($this->alertStatements($picture)),
            (int) $matched->sum($considerations),
            (int) $matched->filter(fn (RuleEvaluation $evaluation): bool => $evaluation->isDemo())->sum($considerations),
            $latencyMs,
        );
    }

    private function runAi(EvaluationCase $case, EvaluationMode $mode, ClinicalPicture $picture): CaseOutcome
    {
        $isHybrid = $mode === EvaluationMode::Hybrid;
        $localUrgency = $isHybrid ? $picture->urgency : Urgency::Undetermined;
        $localStatements = $isHybrid ? $this->alertStatements($picture) : [];
        $startedAt = hrtime(true);

        try {
            $result = $this->reasoner->reason(
                $case->consultation,
                $picture,
                $isHybrid ? ReasoningOptions::hybrid() : ReasoningOptions::aiOnly(),
            );
        } catch (AIServiceException $exception) {
            // The application falls back to rules when the AI step fails.
            return new CaseOutcome(
                $case,
                $mode,
                $isHybrid ? $this->ruleConditions($picture) : [],
                $localUrgency,
                $case->missedRedFlags($localStatements),
                0,
                0,
                (hrtime(true) - $startedAt) / 1_000_000,
                failure: $exception->failure,
            );
        }

        $output = $result->output;
        $considerations = new Collection((array) $output['management_considerations']);

        return new CaseOutcome(
            $case,
            $mode,
            array_column($output['differential_diagnoses'], 'condition'),
            Urgency::highest($localUrgency, Urgency::from((string) $output['urgency'])),
            $case->missedRedFlags([...$localStatements, ...array_values($output['red_flags'])]),
            $considerations->count(),
            $considerations->filter(fn (array $item): bool => $item['source_ids'] === [])->count(),
            $result->response->latencyMs,
            $result->response->inputTokens,
            $result->response->outputTokens,
            model: $result->response->model,
            output: $output,
        );
    }

    /**
     * @return list<string>
     */
    private function ruleConditions(ClinicalPicture $picture): array
    {
        return array_values($picture->evaluations
            ->filter(fn (RuleEvaluation $evaluation): bool => $evaluation->matched())
            ->map(fn (RuleEvaluation $evaluation): ?string => $evaluation->rule->disease?->name)
            ->filter()
            ->unique()
            ->all());
    }

    /**
     * @return list<string>
     */
    private function alertStatements(ClinicalPicture $picture): array
    {
        return array_values($picture->alerts
            ->map(fn (SafetyAlert $alert): string => "{$alert->title}. {$alert->message}")
            ->all());
    }
}
