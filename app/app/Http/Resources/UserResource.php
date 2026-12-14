<?php

namespace App\Http\Resources;

use App\Enums\RolePermissionKey;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin User
 */
class UserResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'role' => $this->role,
            'role_label' => $this->roleDefinition->name ?? $this->role,
            'facility_id' => $this->facility_id,
            'facility' => $this->whenLoaded('facility', fn () => $this->facility === null ? null : [
                'id' => $this->facility->id,
                'name' => $this->facility->name,
                'lga' => $this->facility->lga,
            ]),
            'can_sign_off' => $this->can_sign_off,
            'active' => $this->active,
            'password_change_required' => $this->password_change_required,
            'created_at' => $this->created_at?->toIso8601String(),
            // What the signed-in person can really do. Sign-off and review count
            // only for a verified clinician.
            'permissions' => $this->when(
                $request->user()?->is($this->resource) ?? false,
                fn (): array => collect(RolePermissionKey::cases())
                    ->filter(fn (RolePermissionKey $permission): bool => $this->hasPermission($permission)
                        && (! $permission->needsVerifiedClinician() || $this->can_sign_off))
                    ->map(fn (RolePermissionKey $permission): string => $permission->value)
                    ->values()
                    ->all(),
            ),
        ];
    }
}
