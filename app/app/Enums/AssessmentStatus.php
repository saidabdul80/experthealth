<?php

namespace App\Enums;

enum AssessmentStatus: string
{
    case NeedsInformation = 'needs_information';
    case ProvisionalAssessment = 'provisional_assessment';
    case UrgentReview = 'urgent_review';
    case InsufficientEvidence = 'insufficient_evidence';

    public function label(): string
    {
        return match ($this) {
            self::NeedsInformation => 'Needs information',
            self::ProvisionalAssessment => 'Provisional assessment',
            self::UrgentReview => 'Urgent review',
            self::InsufficientEvidence => 'Insufficient evidence',
        };
    }
}
