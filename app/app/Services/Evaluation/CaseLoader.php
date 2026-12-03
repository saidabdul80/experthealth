<?php

namespace App\Services\Evaluation;

use App\Enums\FindingPresence;
use App\Enums\HistoryType;
use App\Enums\InvestigationStatus;
use App\Enums\Severity;
use App\Enums\Sex;
use App\Models\Consultation;
use App\Models\ConsultationInvestigation;
use App\Models\ConsultationSymptom;
use App\Models\Disease;
use App\Models\Investigation;
use App\Models\Patient;
use App\Models\PatientMedicalHistory;
use App\Models\Symptom;
use App\Models\User;
use App\Models\VitalSign;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\File;
use InvalidArgumentException;

/**
 * Builds evaluation cases as unsaved models, so a run never writes to the
 * clinical tables.
 */
class CaseLoader
{
    /** @var Collection<string, Symptom> */
    private Collection $symptoms;

    /** @var Collection<string, Investigation> */
    private Collection $investigations;

    /** @var list<string> */
    private array $diseaseCodes;

    /**
     * @return array{notice: string, version: int, clinician_reviewed: bool, held_out: bool, cases: list<EvaluationCase>}
     */
    public function load(string $path): array
    {
        /** @var array{notice: string, version: int, clinician_reviewed: bool, held_out: bool, condition_aliases: array<string, list<string>>, cases: list<array<string, mixed>>} $file */
        $file = File::json($path, JSON_THROW_ON_ERROR);

        $this->symptoms = Symptom::query()->get()->toBase()->keyBy('code');
        $this->investigations = Investigation::query()->get()->toBase()->keyBy('code');
        $this->diseaseCodes = array_values(Disease::query()->pluck('code')->all());

        return [
            'notice' => $file['notice'],
            'version' => $file['version'],
            'clinician_reviewed' => $file['clinician_reviewed'],
            'held_out' => $file['held_out'],
            'cases' => array_map(fn (array $case): EvaluationCase => $this->case($case, $file['condition_aliases']), $file['cases']),
        ];
    }

    /**
     * @param  array<string, mixed>  $case
     * @param  array<string, list<string>>  $aliases
     */
    private function case(array $case, array $aliases): EvaluationCase
    {
        $condition = $case['expected']['condition'];

        if ($condition !== null && ! isset($aliases[$condition])) {
            throw new InvalidArgumentException("Case {$case['id']} expects the unknown condition {$condition}.");
        }

        return new EvaluationCase(
            $case['id'],
            $case['title'],
            $this->consultation($case),
            $condition,
            in_array($condition, $this->diseaseCodes, true),
            $aliases[$condition ?? ''] ?? [],
            $case['expected']['urgent'],
            $case['expected']['red_flags'],
        );
    }

    /**
     * @param  array<string, mixed>  $case
     */
    private function consultation(array $case): Consultation
    {
        $patient = new Patient([
            'name' => 'Synthetic Evaluation Case',
            'sex' => Sex::from($case['sex']),
            'date_of_birth' => now()->subYears($case['age_years'])->subMonths(3)->toDateString(),
        ]);

        $patient->setRelation('medicalHistories', new EloquentCollection(array_map(
            fn (array $item): PatientMedicalHistory => new PatientMedicalHistory([
                'type' => HistoryType::from($item['type']),
                'description' => $item['description'],
            ]),
            $case['medical_history'] ?? [],
        )));

        $consultation = new Consultation([
            'chief_complaint' => $case['complaint'],
            'history' => $case['history'],
            'examination_notes' => $case['examination'] ?? null,
        ]);

        return $consultation
            ->setRelation('patient', $patient)
            ->setRelation('staff', new User(['name' => 'Synthetic Evaluation Staff']))
            ->setRelation('symptoms', $this->findings($case))
            ->setRelation('vitalSigns', $this->vitalSigns($case['vitals']))
            ->setRelation('investigations', $this->results($case['investigations'] ?? []));
    }

    /**
     * @param  array<string, mixed>  $case
     * @return EloquentCollection<int, ConsultationSymptom>
     */
    private function findings(array $case): EloquentCollection
    {
        $findings = [];

        foreach ($case['symptoms'] as $code => $detail) {
            $findings[] = $this->finding($code, FindingPresence::Present, $detail);
        }

        foreach ($case['absent'] as $code) {
            $findings[] = $this->finding($code, FindingPresence::Absent);
        }

        return new EloquentCollection($findings);
    }

    /**
     * @param  array{days?: int, severity?: string}  $detail
     */
    private function finding(string $code, FindingPresence $presence, array $detail = []): ConsultationSymptom
    {
        $symptom = $this->symptoms->get($code)
            ?? throw new InvalidArgumentException("The symptom {$code} is not in the catalogue.");

        return (new ConsultationSymptom([
            'symptom_id' => $symptom->id,
            'presence' => $presence,
            'duration_days' => $detail['days'] ?? null,
            'severity' => isset($detail['severity']) ? Severity::from($detail['severity']) : null,
        ]))->setRelation('symptom', $symptom);
    }

    /**
     * @param  list<array<string, int|float>>  $readings
     * @return EloquentCollection<int, VitalSign>
     */
    private function vitalSigns(array $readings): EloquentCollection
    {
        $vitalSigns = [];

        foreach ($readings as $index => $reading) {
            $vitalSigns[] = new VitalSign([...$reading, 'recorded_at' => Carbon::now()->subMinutes(10 * $index)]);
        }

        return new EloquentCollection($vitalSigns);
    }

    /**
     * @param  list<array{code: string, result: string, value?: float|int}>  $results
     * @return EloquentCollection<int, ConsultationInvestigation>
     */
    private function results(array $results): EloquentCollection
    {
        return new EloquentCollection(array_map(function (array $result): ConsultationInvestigation {
            $investigation = $this->investigations->get($result['code'])
                ?? throw new InvalidArgumentException("The investigation {$result['code']} is not in the catalogue.");

            return (new ConsultationInvestigation([
                'investigation_id' => $investigation->id,
                'status' => InvestigationStatus::Resulted,
                'result' => $result['result'],
                'result_value' => $result['value'] ?? null,
                'unit' => $investigation->default_unit,
                'reference_range' => $investigation->default_reference_range,
            ]))->setRelation('investigation', $investigation);
        }, $results));
    }
}
