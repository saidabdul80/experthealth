<?php

namespace App\Enums;

enum HistoryType: string
{
    case Condition = 'condition';
    case Allergy = 'allergy';
    case Medication = 'medication';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Condition => 'Condition',
            self::Allergy => 'Allergy',
            self::Medication => 'Medication',
            self::Other => 'Other',
        };
    }
}
