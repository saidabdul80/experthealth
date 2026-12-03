<?php

namespace App\Enums;

enum InvestigationStatus: string
{
    case Requested = 'requested';
    case Resulted = 'resulted';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Requested => 'Requested',
            self::Resulted => 'Resulted',
            self::Cancelled => 'Cancelled',
        };
    }
}
