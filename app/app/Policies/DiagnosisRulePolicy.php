<?php

namespace App\Policies;

use App\Enums\RolePermissionKey;
use App\Models\DiagnosisRule;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Administrators author and publish clinical content. Approval always comes from
 * a clinical reviewer who did not write it.
 */
class DiagnosisRulePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission(RolePermissionKey::ViewClinicalContent)
            || $user->hasPermission(RolePermissionKey::ManageClinicalContent)
            || $user->hasPermission(RolePermissionKey::ReviewClinicalContent);
    }

    public function view(User $user, DiagnosisRule $rule): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->hasPermission(RolePermissionKey::ManageClinicalContent);
    }

    public function update(User $user, DiagnosisRule $rule): bool
    {
        return $user->hasPermission(RolePermissionKey::ManageClinicalContent);
    }

    public function review(User $user, DiagnosisRule $rule): Response
    {
        if (! $user->isClinicalReviewer()) {
            return Response::deny('Only an authorised clinical reviewer can approve clinical content.');
        }

        return $rule->created_by === $user->id
            ? Response::deny('You cannot review content you wrote yourself.')
            : Response::allow();
    }
}
