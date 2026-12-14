<?php

namespace App\Policies;

use App\Enums\RolePermissionKey;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Patient records belong to the facility that registered them. Administrators
 * manage the system and have no access to individual clinical records.
 */
class PatientPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission(RolePermissionKey::ManagePatients) && $user->facility_id !== null;
    }

    public function view(User $user, Patient $patient): Response
    {
        return $this->withinFacility($user, $patient);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, Patient $patient): Response
    {
        return $this->withinFacility($user, $patient);
    }

    public function delete(User $user, Patient $patient): Response
    {
        $access = $this->withinFacility($user, $patient);

        if ($access->denied()) {
            return $access;
        }

        if (! $user->canSignOffConsultations()) {
            return Response::deny('Only staff with clinical sign-off can remove a patient record.');
        }

        return $patient->consultations()->exists()
            ? Response::deny('A patient with consultations cannot be removed.')
            : Response::allow();
    }

    private function withinFacility(User $user, Patient $patient): Response
    {
        return $user->hasPermission(RolePermissionKey::ManagePatients) && $user->belongsToFacility($patient->facility_id)
            ? Response::allow()
            : Response::denyAsNotFound();
    }
}
