<?php

namespace App\Policies;

use App\Enums\ConsultationStatus;
use App\Enums\RolePermissionKey;
use App\Models\Consultation;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class ConsultationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission(RolePermissionKey::ManageConsultations) && $user->facility_id !== null;
    }

    public function view(User $user, Consultation $consultation): Response
    {
        return $this->withinFacility($user, $consultation);
    }

    public function update(User $user, Consultation $consultation): Response
    {
        $access = $this->withinFacility($user, $consultation);

        if ($access->denied()) {
            return $access;
        }

        return $consultation->isOpen()
            ? Response::allow()
            : Response::deny('This consultation is completed and read-only. Use an amendment instead.');
    }

    /**
     * Record the final clinical decision on an open consultation, or complete it.
     */
    public function signOff(User $user, Consultation $consultation): Response
    {
        $access = $this->clinician($user, $consultation);

        if ($access->denied()) {
            return $access;
        }

        return $consultation->isOpen()
            ? Response::allow()
            : Response::deny('This consultation is completed and read-only. Use an amendment instead.');
    }

    public function amend(User $user, Consultation $consultation): Response
    {
        return $this->completedOnly($user, $consultation, 'Only a completed consultation can be amended.');
    }

    public function release(User $user, Consultation $consultation): Response
    {
        return $this->completedOnly($user, $consultation, 'Complete the consultation before releasing it.');
    }

    /**
     * Patients may read their own consultation once its current decision has
     * been released to them.
     */
    public function viewReleased(User $user, Consultation $consultation): Response
    {
        $isOwner = $user->isPatient()
            && $user->hasPermission(RolePermissionKey::ViewPatientPortal)
            && $consultation->patient->user_id === $user->id;
        $isReleased = $consultation->status === ConsultationStatus::Completed
            && $consultation->currentDiagnosis?->released_at !== null;

        return $isOwner && $isReleased ? Response::allow() : Response::denyAsNotFound();
    }

    private function completedOnly(User $user, Consultation $consultation, string $message): Response
    {
        $access = $this->clinician($user, $consultation);

        if ($access->denied()) {
            return $access;
        }

        return $consultation->isOpen() ? Response::deny($message) : Response::allow();
    }

    private function clinician(User $user, Consultation $consultation): Response
    {
        $access = $this->withinFacility($user, $consultation);

        if ($access->denied()) {
            return $access;
        }

        return $user->canSignOffConsultations()
            ? Response::allow()
            : Response::deny('Clinical sign-off permission is required.');
    }

    private function withinFacility(User $user, Consultation $consultation): Response
    {
        return $user->hasPermission(RolePermissionKey::ManageConsultations) && $user->belongsToFacility($consultation->facility_id)
            ? Response::allow()
            : Response::denyAsNotFound();
    }
}
