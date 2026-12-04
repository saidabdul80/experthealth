<?php

namespace App\Http\Resources;

use App\Models\Consultation;
use App\Services\Clinical\ClinicalPictureService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Gate;

/**
 * Full clinical workspace for one consultation.
 *
 * @mixin Consultation
 */
class ConsultationResource extends JsonResource
{
    /**
     * Relations needed to render the resource without extra queries.
     */
    public const array RELATIONS = [
        'patient.medicalHistories',
        'facility',
        'staff',
        'symptoms.symptom',
        'vitalSigns',
        'investigations.investigation',
        'latestClinicalAssessment',
        'clinicalDiagnoses.disease',
        'clinicalDiagnoses.reviewer',
    ];

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $this->resource->loadMissing(self::RELATIONS);
        $diagnoses = $this->clinicalDiagnoses->sortByDesc('id')->values();

        return [
            'id' => $this->id,
            'chief_complaint' => $this->chief_complaint,
            'history' => $this->history,
            'examination_notes' => $this->examination_notes,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'facility' => $this->facility->name,
            'staff' => $this->staff->name,
            'created_at' => $this->created_at?->toIso8601String(),
            'completed_at' => $this->completed_at?->toIso8601String(),
            'patient' => new PatientResource($this->patient),
            'symptoms' => ConsultationSymptomResource::collection($this->symptoms->sortBy('symptom.name')->values()),
            'vitals' => VitalSignResource::collection($this->vitalSigns->sortByDesc('recorded_at')->values()),
            'investigations' => ConsultationInvestigationResource::collection($this->investigations->sortByDesc('id')->values()),
            'picture' => new ClinicalPictureResource(app(ClinicalPictureService::class)->for($this->resource)),
            'latest_assessment' => $this->latestClinicalAssessment === null ? null : new AiAssessmentResource($this->latestClinicalAssessment),
            'diagnosis' => $diagnoses->isEmpty() ? null : new ClinicalDiagnosisResource($diagnoses->first()),
            'previous_diagnoses' => ClinicalDiagnosisResource::collection($diagnoses->slice(1)->values()),
            'permissions' => [
                'update' => Gate::allows('update', $this->resource),
                'sign_off' => Gate::allows('signOff', $this->resource),
                'amend' => Gate::allows('amend', $this->resource),
                'release' => Gate::allows('release', $this->resource),
            ],
        ];
    }
}
