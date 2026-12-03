<?php

namespace App\Enums;

enum ConsultationStatus: string
{
    case Draft = 'draft';
    case InProgress = 'in_progress';
    case AwaitingReview = 'awaiting_review';
    case Completed = 'completed';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::InProgress => 'In progress',
            self::AwaitingReview => 'Awaiting review',
            self::Completed => 'Completed',
        };
    }

    public function isOpen(): bool
    {
        return $this !== self::Completed;
    }
}
