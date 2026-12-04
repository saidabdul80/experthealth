<?php

namespace App\Services\AI;

use App\Enums\ConsultationAction;
use App\Enums\ConsultationStatus;
use App\Models\Consultation;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

/**
 * Describes what this member of staff can do next on the consultation page, so
 * guidance never points to a step that is not available to them.
 */
class ConsultationGuide
{
    /**
     * @return array{status: string, available_actions: list<array{action: string, label: string, location: string}>, not_recorded: list<string>}
     */
    public function context(Consultation $consultation, User $user): array
    {
        $consultation->loadMissing(['patient.medicalHistories', 'symptoms', 'vitalSigns', 'investigations']);

        return [
            'status' => $consultation->status->label(),
            'available_actions' => array_map(fn (ConsultationAction $action): array => [
                'action' => $action->value,
                'label' => $action->label(),
                'location' => $action->location(),
            ], $this->actions($consultation, $user)),
            'not_recorded' => array_keys(array_filter([
                'vital signs' => $consultation->vitalSigns->isEmpty(),
                'symptoms' => $consultation->symptoms->isEmpty(),
                'history of this complaint' => blank($consultation->history),
                'examination' => blank($consultation->examination_notes),
                'investigations' => $consultation->investigations->isEmpty(),
                'allergies, medicines and past conditions' => $consultation->patient->medicalHistories->isEmpty(),
            ])),
        ];
    }

    /**
     * @return list<ConsultationAction>
     */
    public function actions(Consultation $consultation, ?User $user): array
    {
        if ($user === null) {
            return [];
        }

        $gate = Gate::forUser($user);
        $actions = [];

        if ($gate->allows('update', $consultation)) {
            $actions = [
                ConsultationAction::RecordVitals,
                ConsultationAction::EditSymptoms,
                ConsultationAction::EditNotes,
                ConsultationAction::AddInvestigation,
            ];

            if (! $user->canSignOffConsultations() && $consultation->status !== ConsultationStatus::AwaitingReview) {
                $actions[] = ConsultationAction::RequestReview;
            }
        }

        if ($gate->allows('signOff', $consultation)) {
            $actions[] = ConsultationAction::ClinicalReview;
        }

        return $actions;
    }
}
