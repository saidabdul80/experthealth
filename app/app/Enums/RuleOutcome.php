<?php

namespace App\Enums;

enum RuleOutcome: string
{
    case Matched = 'matched';
    case Possible = 'possible';
    case NotMatched = 'not_matched';

    public function label(): string
    {
        return match ($this) {
            self::Matched => 'Matched',
            self::Possible => 'Needs information',
            self::NotMatched => 'Not matched',
        };
    }
}
