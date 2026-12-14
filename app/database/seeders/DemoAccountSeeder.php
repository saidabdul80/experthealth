<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\HealthFacility;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Fictional facilities and people. Every account uses the password "password".
 */
class DemoAccountSeeder extends Seeder
{
    public function run(): void
    {
        $facilities = collect([
            ['Gwadangaji Demo Clinic', 'Birnin Kebbi'],
            ['Kanta Demo Health Centre', 'Argungu'],
            ['Riverside Demo Primary Health Care', 'Yauri'],
        ])->map(fn (array $facility): HealthFacility => HealthFacility::firstOrCreate(
            ['name' => $facility[0], 'lga' => $facility[1]],
            ['address' => $facility[1].', Kebbi State', 'active' => true],
        ));

        $accounts = [
            ['Demo Administrator', 'admin@demo.test', UserRole::Administrator, null, false],
            ['Dr Halima Sani', 'clinician@demo.test', UserRole::HealthcareStaff, 0, true],
            ['Nurse Musa Garba', 'nurse@demo.test', UserRole::HealthcareStaff, 0, false],
            ['Dr Ibrahim Aliyu', 'argungu@demo.test', UserRole::HealthcareStaff, 1, true],
            ['Dr Grace Yakubu', 'yauri@demo.test', UserRole::HealthcareStaff, 2, true],
            ['Aisha Bello', 'patient@demo.test', UserRole::Patient, null, false],
        ];

        foreach ($accounts as [$name, $email, $role, $facility, $canSignOff]) {
            User::firstOrCreate(['email' => $email], [
                'name' => $name,
                'password' => 'password',
                'role' => $role->value,
                'facility_id' => $facility === null ? null : $facilities[$facility]->id,
                'can_sign_off' => $canSignOff,
                'active' => true,
            ]);
        }
    }
}
