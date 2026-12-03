<?php

namespace App\Models;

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

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property UserRole $role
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

    /**
     * @return BelongsTo<HealthFacility, $this>
     */
    public function facility(): BelongsTo
    {
        return $this->belongsTo(HealthFacility::class, 'facility_id');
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
        return $this->role === UserRole::Administrator;
    }

    public function isStaff(): bool
    {
        return $this->role === UserRole::HealthcareStaff;
    }

    public function isPatient(): bool
    {
        return $this->role === UserRole::Patient;
    }

    /**
     * Clinical sign-off belongs to staff working inside a facility.
     */
    public function canSignOffConsultations(): bool
    {
        return $this->active && $this->isStaff() && $this->can_sign_off && $this->facility_id !== null;
    }

    /**
     * Rules and reference documents may be reviewed by any authorised clinician,
     * including an administrator who also holds clinical sign-off.
     */
    public function isClinicalReviewer(): bool
    {
        return $this->active && $this->can_sign_off && ! $this->isPatient();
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
            'role' => UserRole::class,
            'can_sign_off' => 'boolean',
            'active' => 'boolean',
            'password_change_required' => 'boolean',
        ];
    }
}
