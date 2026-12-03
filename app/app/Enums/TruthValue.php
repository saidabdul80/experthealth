<?php

namespace App\Enums;

enum TruthValue: string
{
    case True = 'true';
    case False = 'false';
    case Unknown = 'unknown';

    public function label(): string
    {
        return match ($this) {
            self::True => 'True',
            self::False => 'False',
            self::Unknown => 'Unknown',
        };
    }
}
