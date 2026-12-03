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
            self::Accepted => 'Accepted suggestion',
            self::Edited => 'Edited suggestion',
            self::Rejected => 'Rejected suggestion',
            self::Manual => 'Own decision, no suggestion used',
        };
    }
}
