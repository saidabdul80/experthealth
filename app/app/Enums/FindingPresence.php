<?php

namespace App\Enums;

enum FindingPresence: string
{
    case Present = 'present';
    case Absent = 'absent';
    case Unknown = 'unknown';

    public function label(): string
    {
        return match ($this) {
            self::Present => 'Present',
            self::Absent => 'Absent',
            self::Unknown => 'Unknown',
        };
    }
}
