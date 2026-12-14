<?php

namespace App\Services\Access;

use App\Enums\RolePermissionKey;
use App\Enums\UserRole;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Which roles a person may see, change and give to others. Facility users work
 * with built-in roles, roles for all facilities and their own facility's roles.
 */
class RoleAccess
{
    /**
     * Roles that are given out in other ways: the fixed super administrator role,
     * and the patient role, which comes from the patient record.
     */
    private const array RESERVED = [UserRole::Administrator->value, UserRole::Patient->value];

    /**
     * @return list<RolePermissionKey>
     */
    public function grantablePermissions(User $actor): array
    {
        return array_values(array_filter(
            RolePermissionKey::cases(),
            fn (RolePermissionKey $permission): bool => $permission !== RolePermissionKey::ViewPatientPortal
                && ($actor->isAdministrator() || $permission->facilityAssignable()),
        ));
    }

    /**
     * Roles shown on the roles page.
     *
     * @return Collection<int, Role>
     */
    public function visibleRoles(User $actor): Collection
    {
        return $this->roles()
            ->reject(fn (Role $role): bool => $role->slug === UserRole::Administrator->value)
            ->filter(fn (Role $role): bool => $actor->isAdministrator()
                || ($role->slug !== UserRole::Patient->value && $this->inScope($actor, $role)))
            ->values();
    }

    public function canEdit(User $actor, Role $role): bool
    {
        if (in_array($role->slug, self::RESERVED, true)) {
            return false;
        }

        return $actor->isAdministrator()
            || (! $role->is_system && $role->facility_id !== null && $role->facility_id === $actor->facility_id
                && $actor->hasPermission(RolePermissionKey::ManageRoles));
    }

    /**
     * Roles that can be given to a staff account.
     *
     * @return Collection<int, Role>
     */
    public function assignableRoles(User $actor): Collection
    {
        return $this->roles()->filter(fn (Role $role): bool => $this->canAssign($actor, $role))->values();
    }

    public function canAssign(User $actor, Role $role): bool
    {
        if ($role->slug === UserRole::Patient->value) {
            return false;
        }

        if ($actor->isAdministrator()) {
            return true;
        }

        return $actor->hasPermission(RolePermissionKey::ManageUsers)
            && ! in_array($role->slug, [UserRole::Administrator->value, UserRole::FacilityAdministrator->value], true)
            && $this->inScope($actor, $role);
    }

    /**
     * @return list<string>
     */
    public function permissionsOf(Role $role): array
    {
        return array_values($role->permissions->pluck('permission')->all());
    }

    private function inScope(User $actor, Role $role): bool
    {
        return $role->facility_id === null || $role->facility_id === $actor->facility_id;
    }

    /**
     * @return Collection<int, Role>
     */
    private function roles(): Collection
    {
        return Role::query()
            ->with(['facility', 'permissions'])
            ->withCount('users')
            ->orderByDesc('is_system')
            ->orderBy('name')
            ->get()
            ->toBase();
    }
}
