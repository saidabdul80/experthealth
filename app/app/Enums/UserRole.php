<?php

namespace App\Enums;

enum UserRole: string
{
    case Administrator = 'administrator';
    case HealthcareStaff = 'healthcare_staff';
    case Patient = 'patient';

    public function label(): string
    {
        return match ($this) {
            self::Administrator => 'Administrator',
            self::HealthcareStaff => 'Healthcare staff',
            self::Patient => 'Patient',
        };
    }
}
