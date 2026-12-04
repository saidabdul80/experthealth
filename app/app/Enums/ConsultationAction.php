<?php

namespace App\Enums;

/**
 * Steps on the consultation page that the assistant may point to.
 */
enum ConsultationAction: string
{
    case None = 'none';
    case RecordVitals = 'record_vitals';
    case EditSymptoms = 'edit_symptoms';
    case EditNotes = 'edit_notes';
    case AddInvestigation = 'add_investigation';
    case RequestReview = 'request_review';
    case ClinicalReview = 'clinical_review';

    public function label(): string
    {
        return __('assistant.actions.'.$this->value.'.label');
    }

    public function location(): string
    {
        return __('assistant.actions.'.$this->value.'.location');
    }
}
