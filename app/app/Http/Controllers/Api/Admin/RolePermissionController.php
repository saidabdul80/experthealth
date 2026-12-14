<?php

namespace App\Http\Controllers\Api\Admin;

use App\Enums\RolePermissionKey;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\RolePermission;
use App\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class RolePermissionController extends Controller
{
    public function index(): JsonResponse
    {
        $assigned = RolePermission::query()->get(['role', 'permission'])
            ->groupBy('role')
            ->map(fn ($permissions) => $permissions->pluck('permission')->values());

        return response()->json([
            'data' => [
                'roles' => collect(UserRole::cases())
                    ->reject(fn (UserRole $role): bool => $role === UserRole::Administrator)
                    ->map(fn (UserRole $role): array => [
                        'value' => $role->value,
                        'label' => $role->label(),
                        'permissions' => $assigned->get($role->value, collect())->all(),
                    ])->values(),
                'permissions' => collect(RolePermissionKey::cases())
                    ->map(fn (RolePermissionKey $permission): array => [
                        'value' => $permission->value,
                        'label' => $permission->label(),
                        'group' => $permission->group(),
                    ])->values(),
            ],
        ]);
    }

    public function update(Request $request, string $role, AuditLogger $audit): JsonResponse
    {
        $selectedRole = UserRole::tryFrom($role);
        abort_unless($selectedRole !== null && $selectedRole !== UserRole::Administrator, 404);

        $data = $request->validate([
            'permissions' => ['present', 'array', 'max:'.count(RolePermissionKey::cases())],
            'permissions.*' => ['required', 'string', 'distinct', Rule::enum(RolePermissionKey::class)],
        ]);

        DB::transaction(function () use ($selectedRole, $data): void {
            RolePermission::query()->where('role', $selectedRole->value)->delete();
            $now = now();
            $records = array_map(fn (string $permission): array => [
                'role' => $selectedRole->value,
                'permission' => $permission,
                'created_at' => $now,
                'updated_at' => $now,
            ], $data['permissions']);

            if ($records !== []) {
                RolePermission::query()->insert($records);
            }
        });
        $audit->record($request->user(), 'role.permissions_updated', 'Role', [
            'role' => $selectedRole->value,
            'permissions' => $data['permissions'],
        ]);

        return $this->index();
    }
}
