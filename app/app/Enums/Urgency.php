<?php

namespace App\Enums;

enum Urgency: string
{
    case Undetermined = 'undetermined';
    case RoutineReview = 'routine_review';
    case PromptReview = 'prompt_review';
    case EmergencyReview = 'emergency_review';

    public function label(): string
    {
        return match ($this) {
            self::Undetermined => 'Undetermined',
            self::RoutineReview => 'Routine review',
            self::PromptReview => 'Prompt review',
            self::EmergencyReview => 'Emergency review',
        };
    }

    public function rank(): int
    {
        return match ($this) {
            self::Undetermined => 0,
            self::RoutineReview => 1,
            self::PromptReview => 2,
            self::EmergencyReview => 3,
        };
    }

    /**
     * Merge urgencies without ever downgrading the highest one supplied.
     */
    public static function highest(self ...$urgencies): self
    {
        $highest = self::Undetermined;

        foreach ($urgencies as $urgency) {
            if ($urgency->rank() > $highest->rank()) {
                $highest = $urgency;
            }
        }

        return $highest;
    }
}
