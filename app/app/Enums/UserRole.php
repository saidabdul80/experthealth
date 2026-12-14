<?php

namespace App\Enums;

enum UserRole: string
{
    case Administrator = 'administrator';
    case FacilityAdministrator = 'facility_administrator';
    case HealthcareStaff = 'healthcare_staff';
    case Patient = 'patient';

    public function label(): string
    {
        return match ($this) {
            self::Administrator => 'Super administrator',
            self::FacilityAdministrator => 'Facility administrator',
            self::HealthcareStaff => 'Healthcare staff',
            self::Patient => 'Patient',
        };
    }
}
