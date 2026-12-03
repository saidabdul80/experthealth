<?php

namespace App\Http\Resources;

use App\Models\Investigation;
use App\Services\Clinical\ClinicalPicture;
use App\Services\Clinical\EvidencePresenter;
use App\Services\Clinical\RuleEvaluation;
use App\Services\Clinical\SafetyAlert;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property ClinicalPicture $resource
 */
class ClinicalPictureResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $presenter = app(EvidencePresenter::class);
        $investigations = Investigation::query()->pluck('name', 'code');

        return [
            'urgency' => $this->resource->urgency->value,
            'urgency_label' => $this->resource->urgency->label(),
            'alerts' => $this->resource->alerts->map(fn (SafetyAlert $alert): array => [
                'code' => $alert->code,
                'title' => $alert->title,
                'message' => $alert->message,
                'urgency' => $alert->urgency->value,
                'source' => $alert->source,
                'evidence' => $presenter->phrases($alert->evidence),
            ])->all(),
            'rules' => $this->resource->evaluations->map(fn (RuleEvaluation $evaluation): array => [
                'id' => $evaluation->rule->id,
                'name' => $evaluation->rule->name,
                'version' => $evaluation->rule->version,
                'disease' => $evaluation->rule->disease?->name,
                'outcome' => $evaluation->outcome->value,
                'is_demo' => $evaluation->isDemo(),
                'summary' => $evaluation->rule->output['summary'] ?? null,
                'urgency' => $evaluation->urgency()->value,
                'considerations' => $evaluation->rule->output['considerations'] ?? [],
                'suggested_investigations' => collect((array) ($evaluation->rule->output['suggested_investigations'] ?? []))
                    ->map(fn (string $code): string => $investigations[$code] ?? $code)
                    ->values()
                    ->all(),
                'source_reference' => $evaluation->rule->source_reference,
                'supporting' => $presenter->phrases($evaluation->result->supporting),
                'contradicting' => $presenter->phrases($evaluation->result->contradicting),
                'missing' => $presenter->phrases($evaluation->result->missing),
            ])->all(),
        ];
    }
}
