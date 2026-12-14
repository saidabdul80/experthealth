<?php

namespace App\Services;

use App\Enums\AiAssessmentState;
use App\Enums\ConsultationStatus;
use App\Enums\ReviewDecision;
use App\Models\AiAssessment;
use App\Models\ClinicalDiagnosis;
use App\Models\Consultation;
use App\Models\HealthFacility;
use App\Models\Patient;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Counts only. Nothing here identifies a patient.
 */
class AggregateReport
{
    /**
     * @return array<string, mixed>
     */
    public function build(CarbonInterface $from, CarbonInterface $to, ?int $facilityId): array
    {
        $consultations = fn (): Builder => Consultation::query()
            ->whereBetween('created_at', [$from, $to])
            ->when($facilityId, fn (Builder $query): Builder => $query->where('facility_id', $facilityId));

        return [
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'totals' => [
                'patients' => Patient::query()->when($facilityId, fn (Builder $query): Builder => $query->where('facility_id', $facilityId))->count(),
                'facilities' => HealthFacility::query()->where('active', true)->when($facilityId, fn (Builder $query): Builder => $query->whereKey($facilityId))->count(),
                'consultations' => $consultations()->count(),
                'completed' => $consultations()->where('status', ConsultationStatus::Completed)->count(),
            ],
            'by_status' => $this->byStatus($consultations()),
            'by_week' => $this->byWeek($consultations()->pluck('created_at'), $from, $to),
            'by_facility' => $this->byFacility($from, $to, $facilityId),
            'diseases' => $this->diseases($from, $to, $facilityId),
            'ai' => $this->aiUsage($from, $to, $facilityId),
            'reviews' => $this->reviews($from, $to, $facilityId),
        ];
    }

    /**
     * @param  Builder<Consultation>  $query
     * @return list<array{label: string, value: int}>
     */
    private function byStatus(Builder $query): array
    {
        $counts = $query->toBase()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return array_map(fn (ConsultationStatus $status): array => [
            'label' => $status->label(),
            'value' => (int) ($counts[$status->value] ?? 0),
        ], ConsultationStatus::cases());
    }

    /**
     * Grouped in PHP so that MySQL and SQLite agree on week boundaries.
     *
     * @param  Collection<int, mixed>  $dates
     * @return list<array{label: string, value: int}>
     */
    private function byWeek(Collection $dates, CarbonInterface $from, CarbonInterface $to): array
    {
        $counts = $dates->countBy(fn (CarbonInterface $date): string => $date->startOfWeek()->toDateString());
        $weeks = [];
        $week = $from->copy()->startOfWeek();

        while ($week <= $to && count($weeks) < 53) {
            $weeks[] = ['label' => $week->toDateString(), 'value' => (int) ($counts[$week->toDateString()] ?? 0)];
            $week = $week->copy()->addWeek();
        }

        return $weeks;
    }

    /**
     * @return list<array{label: string, value: int}>
     */
    private function byFacility(CarbonInterface $from, CarbonInterface $to, ?int $facilityId): array
    {
        $facilities = HealthFacility::query()
            ->when($facilityId, fn (Builder $query): Builder => $query->whereKey($facilityId))
            ->withCount(['consultations' => fn (Builder $query): Builder => $query->whereBetween('created_at', [$from, $to])])
            ->orderByDesc('consultations_count')
            ->orderBy('name')
            ->limit(10)
            ->get();

        $rows = [];

        foreach ($facilities as $facility) {
            $rows[] = ['label' => $facility->name, 'value' => (int) $facility->consultations_count];
        }

        return $rows;
    }

    /**
     * Confirmed by a clinician, on the current decision of a completed consultation.
     *
     * @return list<array{label: string, value: int}>
     */
    private function diseases(CarbonInterface $from, CarbonInterface $to, ?int $facilityId): array
    {
        $rows = [];
        $counts = $this->currentDiagnoses($from, $to, $facilityId)
            ->with('disease')
            ->get()
            ->countBy(fn (ClinicalDiagnosis $diagnosis): string => $diagnosis->disease->name ?? 'Other or uncoded')
            ->sortDesc()
            ->take(10);

        foreach ($counts as $label => $value) {
            $rows[] = ['label' => (string) $label, 'value' => $value];
        }

        return $rows;
    }

    /**
     * @return array<string, int|null>
     */
    private function aiUsage(CarbonInterface $from, CarbonInterface $to, ?int $facilityId): array
    {
        $query = fn (): Builder => AiAssessment::query()
            ->where('is_demo_fixture', false)
            ->whereBetween('created_at', [$from, $to])
            ->when($facilityId, fn (Builder $builder): Builder => $builder->whereRelation('consultation', 'facility_id', $facilityId));
        $completed = fn (): Builder => $query()->where('status', AiAssessmentState::Completed);
        $latency = $completed()->avg('latency_ms');

        return [
            'requests' => $query()->count(),
            'completed' => $completed()->count(),
            'failed' => $query()->where('status', AiAssessmentState::Failed)->count(),
            'input_tokens' => (int) $query()->sum('input_tokens'),
            'output_tokens' => (int) $query()->sum('output_tokens'),
            'average_latency_ms' => $latency === null ? null : (int) round((float) $latency),
        ];
    }

    /**
     * @return list<array{label: string, value: int}>
     */
    private function reviews(CarbonInterface $from, CarbonInterface $to, ?int $facilityId): array
    {
        $counts = $this->currentDiagnoses($from, $to, $facilityId)
            ->toBase()
            ->selectRaw('review_decision, count(*) as total')
            ->groupBy('review_decision')
            ->pluck('total', 'review_decision');

        return array_map(fn (ReviewDecision $decision): array => [
            'label' => $decision->label(),
            'value' => (int) ($counts[$decision->value] ?? 0),
        ], ReviewDecision::cases());
    }

    /**
     * @return Builder<ClinicalDiagnosis>
     */
    private function currentDiagnoses(CarbonInterface $from, CarbonInterface $to, ?int $facilityId): Builder
    {
        return ClinicalDiagnosis::query()
            ->whereIn('id', ClinicalDiagnosis::query()->selectRaw('max(id)')->groupBy('consultation_id'))
            ->whereHas('consultation', fn (Builder $query): Builder => $query
                ->where('status', ConsultationStatus::Completed)
                ->whereBetween('created_at', [$from, $to])
                ->when($facilityId, fn (Builder $inner): Builder => $inner->where('facility_id', $facilityId)));
    }
}
