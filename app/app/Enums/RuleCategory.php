<?php

namespace App\Enums;

enum RuleCategory: string
{
    case Diagnostic = 'diagnostic';
    case Safety = 'safety';

    public function label(): string
    {
        return match ($this) {
            self::Diagnostic => 'Diagnostic',
            self::Safety => 'Safety',
        };
    }
}
