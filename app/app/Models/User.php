<?php

namespace App\Models;

use App\Enums\RolePermissionKey;
use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property string $role
 * @property int|null $facility_id
 * @property bool $can_sign_off
 * @property bool $active
 * @property bool $password_change_required
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'email', 'password', 'role', 'facility_id', 'can_sign_off', 'active', 'password_change_required'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /** @var list<string>|null */
    private ?array $rolePermissionCache = null;

    /**
     * @return BelongsTo<HealthFacility, $this>
     */
    public function facility(): BelongsTo
    {
        return $this->belongsTo(HealthFacility::class, 'facility_id');
    }

    /** @return BelongsTo<Role, $this> */
    public function roleDefinition(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'role', 'slug');
    }

    /**
     * @return HasOne<Patient, $this>
     */
    public function patient(): HasOne
    {
        return $this->hasOne(Patient::class);
    }

    public function isAdministrator(): bool
    {
        return $this->role === UserRole::Administrator->value;
    }

    public function isFacilityAdministrator(): bool
    {
        return $this->role === UserRole::FacilityAdministrator->value && $this->facility_id !== null;
    }

    public function canManageFacility(?int $facilityId): bool
    {
        return $this->isAdministrator()
            || ($this->belongsToFacility($facilityId) && $this->hasPermission(RolePermissionKey::ManageFacilities));
    }

    public function hasPermission(RolePermissionKey|string $permission): bool
    {
        $permissionValue = $permission instanceof RolePermissionKey ? $permission->value : $permission;

        if ($this->isAdministrator()) {
            return ! in_array($permissionValue, [
                RolePermissionKey::ManagePatients->value,
                RolePermissionKey::ManageConsultations->value,
                RolePermissionKey::SignOffConsultations->value,
                RolePermissionKey::ViewPatientPortal->value,
            ], true);
        }

        $facilityPermissions = [
            RolePermissionKey::ManagePatients->value,
            RolePermissionKey::ManageConsultations->value,
            RolePermissionKey::SignOffConsultations->value,
            RolePermissionKey::ManageUsers->value,
            RolePermissionKey::ManageFacilities->value,
            RolePermissionKey::ManageRoles->value,
            RolePermissionKey::ViewReports->value,
            RolePermissionKey::ViewAuditLogs->value,
        ];

        if ($this->facility_id === null && in_array($permissionValue, $facilityPermissions, true)) {
            return false;
        }

        if (! $this->relationLoaded('roleDefinition')) {
            $this->setRelation('roleDefinition', $this->roleDefinition()->first());
        }
        $role = $this->getRelation('roleDefinition');
        if ($role === null || ($role->facility_id !== null && ! $this->belongsToFacility($role->facility_id))) {
            return false;
        }

        if ($this->rolePermissionCache === null) {
            $this->rolePermissionCache = [];

            foreach (DB::table('role_permissions')->where('role', $this->role)->pluck('permission') as $rolePermission) {
                $this->rolePermissionCache[] = (string) $rolePermission;
            }
        }

        return in_array($permissionValue, $this->rolePermissionCache, true);
    }

    public function isStaff(): bool
    {
        return $this->facility_id !== null && $this->hasPermission(RolePermissionKey::ManagePatients);
    }

    public function isPatient(): bool
    {
        return $this->role === UserRole::Patient->value;
    }

    /**
     * Clinical sign-off belongs to staff working inside a facility.
     */
    public function canSignOffConsultations(): bool
    {
        return $this->active
            && $this->hasPermission(RolePermissionKey::SignOffConsultations)
            && $this->can_sign_off
            && $this->facility_id !== null;
    }

    /**
     * Rules and reference documents may be reviewed by any authorised clinician,
     * including an administrator who also holds clinical sign-off.
     */
    public function isClinicalReviewer(): bool
    {
        return $this->active
            && $this->hasPermission(RolePermissionKey::ReviewClinicalContent)
            && $this->can_sign_off
            && ! $this->isPatient();
    }

    /**
     * Signs the person out everywhere, when sessions are kept in the database.
     */
    public function endSessions(): void
    {
        if (config('session.driver') === 'database') {
            DB::table((string) config('session.table', 'sessions'))->where('user_id', $this->id)->delete();
        }
    }

    public function belongsToFacility(?int $facilityId): bool
    {
        return $facilityId !== null && $this->facility_id === $facilityId;
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'can_sign_off' => 'boolean',
            'active' => 'boolean',
            'password_change_required' => 'boolean',
        ];
    }
}
