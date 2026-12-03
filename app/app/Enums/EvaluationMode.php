<?php

namespace App\Enums;

enum EvaluationMode: string
{
    case Rules = 'rules';
    case AiOnly = 'ai';
    case Hybrid = 'hybrid';

    public function label(): string
    {
        return match ($this) {
            self::Rules => 'Rules only',
            self::AiOnly => 'AI only',
            self::Hybrid => 'Hybrid',
        };
    }

    public function usesAi(): bool
    {
        return $this !== self::Rules;
    }
}
