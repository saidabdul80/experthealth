<?php

namespace App\Enums;

enum ReviewDecision: string
{
    case Accepted = 'accepted';
    case Edited = 'edited';
    case Rejected = 'rejected';
    case Manual = 'manual';

    public function label(): string
    {
        return match ($this) {
            self::Accepted => 'Accepted AI suggestion',
            self::Edited => 'Edited AI suggestion',
            self::Rejected => 'Rejected AI suggestion',
            self::Manual => 'Manual decision, no AI',
        };
    }
}
