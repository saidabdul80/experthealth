<?php

namespace App\Enums;

enum RuleStatus: string
{
    case Draft = 'draft';
    case Demo = 'demo';
    case InReview = 'in_review';
    case Approved = 'approved';
    case Active = 'active';
    case Inactive = 'inactive';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Demo => 'Demo only',
            self::InReview => 'In review',
            self::Approved => 'Approved',
            self::Active => 'Active',
            self::Inactive => 'Inactive',
        };
    }

    /**
     * Only unreviewed content may be edited in place. Anything that has been
     * reviewed needs a new version so past assessments stay reproducible.
     */
    public function isEditable(): bool
    {
        return in_array($this, [self::Draft, self::Demo], true);
    }
}
