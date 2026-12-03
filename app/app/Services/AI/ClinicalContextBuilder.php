<?php

namespace App\Services\AI;

use App\Enums\FindingPresence;
use App\Enums\InvestigationStatus;
use App\Models\Consultation;
use App\Models\ConsultationInvestigation;
use App\Models\ConsultationSymptom;
use App\Models\KnowledgeChunk;
use App\Models\PatientMedicalHistory;
use App\Services\Clinical\ClinicalFactsBuilder;
use App\Services\Clinical\ClinicalPicture;
use App\Services\Clinical\RuleEvaluation;
use App\Services\Clinical\SafetyAlert;
use Illuminate\Support\Collection;

/**
 * Builds the minimised context that leaves the application. This is an
 * allowlist: a value is only sent when it is named here.
 */
class ClinicalContextBuilder
{
    private const array VITALS = ['temperature_c', 'systolic_bp', 'diastolic_bp', 'pulse', 'respiratory_rate', 'spo2', 'weight_kg', 'height_cm', 'bp_reading_count', 'elevated_bp_reading_count'];

    public function __construct(private readonly FreeTextSanitizer $sanitizer) {}

    /**
     * @param  Collection<int, KnowledgeChunk>  $sources
     * @return array<string, mixed>
     */
    public function build(Consultation $consultation, ClinicalPicture $picture, Collection $sources, ReasoningOptions $options): array
    {
        $consultation->loadMissing([...ClinicalFactsBuilder::RELATIONS, 'staff']);

        $context = [
            'patient' => $this->patient($consultation),
            'chief_complaint' => $this->clean($consultation, $consultation->chief_complaint),
            'history' => $this->clean($consultation, $consultation->history),
            'examination_notes' => $this->clean($consultation, $consultation->examination_notes),
            'symptoms' => $this->symptoms($consultation),
            'vital_signs' => $this->vitals($picture),
            'medical_history' => $this->medicalHistory($consultation),
            'investigations' => $this->investigations($consultation),
        ];

        if ($options->includeRules) {
            $context['safety_alerts'] = $picture->alerts
                ->map(fn (SafetyAlert $alert): array => ['title' => $alert->title, 'urgency' => $alert->urgency->value])
                ->all();
            $context['rule_findings'] = $picture->evaluations
                ->map(fn (RuleEvaluation $evaluation): array => $this->ruleFinding($evaluation))
                ->all();
        }

        if ($options->includeKnowledge) {
            $context['reference_excerpts'] = $sources
                ->map(fn (KnowledgeChunk $chunk): array => [
                    'source_id' => $chunk->sourceId(),
                    'title' => $chunk->document->title,
                    'section' => $chunk->section,
                    'excerpt' => $chunk->content,
                ])
                ->values()
                ->all();
        }

        return $context;
    }

    public function clean(Consultation $consultation, ?string $text): string
    {
        return $this->sanitizer->sanitize($text, $consultation->patient, [$consultation->staff->name]);
    }

    /**
     * Age is reduced to whole years, or months for infants, and very high ages
     * are grouped because they can identify a person.
     *
     * @return array{age: string, sex: string}
     */
    private function patient(Consultation $consultation): array
    {
        $years = $consultation->patient->ageInYears();

        return [
            'age' => match (true) {
                $years >= 90 => '90 years or older',
                $years < 2 => $consultation->patient->ageInMonths().' months',
                default => "{$years} years",
            },
            'sex' => $consultation->patient->sex->value,
        ];
    }

    /**
     * @return array{present: list<array<string, mixed>>, absent: list<string>, unknown: list<string>}
     */
    private function symptoms(Consultation $consultation): array
    {
        $groups = ['present' => [], 'absent' => [], 'unknown' => []];

        foreach ($consultation->symptoms as $finding) {
            if ($finding->presence === FindingPresence::Present) {
                $groups['present'][] = $this->presentSymptom($consultation, $finding);
            } else {
                $groups[$finding->presence->value][] = $finding->symptom->name;
            }
        }

        return $groups;
    }

    /**
     * @return array<string, mixed>
     */
    private function presentSymptom(Consultation $consultation, ConsultationSymptom $finding): array
    {
        return array_filter([
            'name' => $finding->symptom->name,
            'severity' => $finding->severity?->value,
            'duration_days' => $finding->duration_days,
            'notes' => $this->clean($consultation, $finding->notes),
        ], fn (mixed $value): bool => $value !== null && $value !== '');
    }

    /**
     * @return array<string, string|int|float>
     */
    private function vitals(ClinicalPicture $picture): array
    {
        $vitals = [];

        foreach (self::VITALS as $measure) {
            $value = $picture->facts->get("vitals.{$measure}");

            if ($value !== null) {
                $vitals[$measure] = $value;
            }
        }

        return $vitals;
    }

    /**
     * @return array<string, list<string>>
     */
    private function medicalHistory(Consultation $consultation): array
    {
        return $consultation->patient->medicalHistories
            ->groupBy(fn (PatientMedicalHistory $history): string => $history->type->value)
            ->map(fn (Collection $items): array => array_values($items
                ->map(fn (PatientMedicalHistory $history): string => $this->clean($consultation, $history->description))
                ->all()))
            ->all();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function investigations(Consultation $consultation): array
    {
        return array_values($consultation->investigations
            ->reject(fn (ConsultationInvestigation $record): bool => $record->status === InvestigationStatus::Cancelled)
            ->map(fn (ConsultationInvestigation $record): array => array_filter([
                'name' => $record->investigation->name,
                'status' => $record->status->value,
                'result' => $this->clean($consultation, $record->result),
                'unit' => $record->unit,
                'reference_range' => $record->reference_range,
            ], fn (mixed $value): bool => $value !== null && $value !== ''))
            ->all());
    }

    /**
     * @return array<string, mixed>
     */
    private function ruleFinding(RuleEvaluation $evaluation): array
    {
        $fields = fn (array $evidence): array => array_values(array_unique(array_column($evidence, 'field')));

        return [
            'rule' => $evaluation->rule->name,
            'condition' => $evaluation->rule->disease?->name,
            'outcome' => $evaluation->outcome->value,
            'reviewed' => ! $evaluation->isDemo(),
            'supporting' => $fields($evaluation->result->supporting),
            'missing' => $fields($evaluation->result->missing),
        ];
    }
}
