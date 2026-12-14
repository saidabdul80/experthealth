<?php

namespace App\Http\Controllers\Api\Admin;

use App\Enums\RolePermissionKey;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\RolePermission;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class RolePermissionController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $roles = Role::query()
            ->with('facility')
            ->withCount('users')
            ->when(! $user->isAdministrator(), fn (Builder $query): Builder => $query->where(function (Builder $scope) use ($user): void {
                $scope->where(function (Builder $system): void {
                    $system->where('is_system', true)->whereNotIn('slug', [UserRole::Administrator->value, UserRole::Patient->value]);
                })->orWhere('facility_id', $user->facility_id);
            }))
            ->where('slug', '!=', UserRole::Administrator->value)
            ->orderByDesc('is_system')
            ->orderBy('name')
            ->get();
        $assigned = RolePermission::query()->whereIn('role', $roles->pluck('slug'))
            ->get(['role', 'permission'])
            ->groupBy('role')
            ->map(fn ($permissions): array => $permissions->pluck('permission')->values()->all());

        return response()->json(['data' => [
            'roles' => $roles->map(fn (Role $role): array => [
                'value' => $role->slug,
                'label' => $role->name,
                'facility_id' => $role->facility_id,
                'facility_name' => $role->facility?->name,
                'is_system' => $role->is_system,
                'editable' => $user->isAdministrator() ? $role->slug !== UserRole::Administrator->value : ! $role->is_system,
                'users_count' => $role->users_count,
                'permissions' => $assigned->get($role->slug, []),
            ])->values(),
            'permissions' => collect(RolePermissionKey::cases())
                ->reject(fn (RolePermissionKey $permission): bool => ! $user->isAdministrator() && ! $permission->facilityAssignable())
                ->map(fn (RolePermissionKey $permission): array => [
                    'value' => $permission->value,
                    'label' => $permission->label(),
                    'group' => $permission->group(),
                    'facility_assignable' => $permission->facilityAssignable(),
                ])->values(),
        ]]);
    }

    public function store(Request $request, AuditLogger $audit): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->isAdministrator() || $user->hasPermission(RolePermissionKey::ManageRoles), 403);

        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:80'],
            'facility_id' => ['nullable', 'integer', Rule::exists('health_facilities', 'id')->where('active', true)],
            'permissions' => ['present', 'array', 'max:'.count(RolePermissionKey::cases())],
            'permissions.*' => ['required', 'string', 'distinct', Rule::enum(RolePermissionKey::class)],
        ]);
        $facilityId = $user->isAdministrator() ? ($data['facility_id'] ?? null) : $user->facility_id;
        abort_unless($user->isAdministrator() || $facilityId !== null, 403);
        $this->authorizePermissions($user, $data['permissions']);
        $this->validateUniqueName($data['name'], $facilityId);

        $stem = trim(Str::limit(Str::slug($data['name']), 24, ''), '-') ?: 'role';
        $role = DB::transaction(function () use ($data, $facilityId, $stem): Role {
            $role = Role::create([
                'slug' => $stem.'-'.Str::lower(Str::random(6)),
                'name' => $data['name'],
                'facility_id' => $facilityId,
                'is_system' => false,
            ]);
            $this->syncPermissions($role, $data['permissions']);

            return $role;
        });
        $audit->record($user, 'role.created', $role, ['facility_id' => $role->facility_id, 'permissions' => $data['permissions']]);

        return $this->index($request);
    }

    public function update(Request $request, string $role, AuditLogger $audit): JsonResponse
    {
        $selectedRole = Role::query()->where('slug', $role)->firstOrFail();
        $this->authorizeRoleManagement($request->user(), $selectedRole);

        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:80'],
            'permissions' => ['present', 'array', 'max:'.count(RolePermissionKey::cases())],
            'permissions.*' => ['required', 'string', 'distinct', Rule::enum(RolePermissionKey::class)],
        ]);
        $this->authorizePermissions($request->user(), $data['permissions']);
        $this->validateUniqueName($data['name'], $selectedRole->facility_id, $selectedRole->id);

        DB::transaction(function () use ($selectedRole, $data): void {
            $selectedRole->update(['name' => $data['name']]);
            $this->syncPermissions($selectedRole, $data['permissions']);
        });
        $audit->record($request->user(), 'role.updated', $selectedRole, ['permissions' => $data['permissions']]);

        return $this->index($request);
    }

    public function destroy(Request $request, string $role, AuditLogger $audit): JsonResponse
    {
        $selectedRole = Role::query()->where('slug', $role)->firstOrFail();
        abort_unless(! $selectedRole->is_system, 403, 'System roles cannot be deleted.');
        $this->authorizeRoleManagement($request->user(), $selectedRole);
        abort_if($selectedRole->users()->exists(), 422, 'Roles assigned to users cannot be deleted.');

        DB::transaction(function () use ($selectedRole): void {
            $selectedRole->permissions()->delete();
            $selectedRole->delete();
        });
        $audit->record($request->user(), 'role.deleted', 'Role', ['role' => $selectedRole->slug, 'facility_id' => $selectedRole->facility_id]);

        return $this->index($request);
    }

    private function authorizeRoleManagement(User $user, Role $role): void
    {
        abort_unless($role->slug !== UserRole::Administrator->value, 403, 'The Super administrator role is fixed.');

        if ($role->is_system) {
            abort_unless($user->isAdministrator(), 403);

            return;
        }

        abort_unless($user->isAdministrator() || (
            $user->hasPermission(RolePermissionKey::ManageRoles)
            && $role->facility_id === $user->facility_id
        ), 403);
    }

    /** @param list<string> $permissions */
    private function authorizePermissions(User $user, array $permissions): void
    {
        if ($user->isAdministrator()) {
            return;
        }

        $allowed = array_map(
            fn (RolePermissionKey $permission): string => $permission->value,
            array_filter(RolePermissionKey::cases(), fn (RolePermissionKey $permission): bool => $permission->facilityAssignable()),
        );
        abort_unless(array_diff($permissions, $allowed) === [], 403, 'Facility roles can only receive facility-scoped permissions.');
    }

    private function validateUniqueName(string $name, ?int $facilityId, ?int $ignoreId = null): void
    {
        $query = Role::query()->where('name', $name)
            ->when($facilityId === null, fn (Builder $builder): Builder => $builder->whereNull('facility_id'), fn (Builder $builder): Builder => $builder->where('facility_id', $facilityId))
            ->when($ignoreId !== null, fn (Builder $builder): Builder => $builder->where('id', '!=', $ignoreId));

        abort_if($query->exists(), 422, 'A role with this name already exists in this scope.');
    }

    /** @param list<string> $permissions */
    private function syncPermissions(Role $role, array $permissions): void
    {
        $role->permissions()->delete();
        $now = now();
        $records = array_map(fn (string $permission): array => [
            'role' => $role->slug,
            'permission' => $permission,
            'created_at' => $now,
            'updated_at' => $now,
        ], $permissions);

        if ($records !== []) {
            RolePermission::query()->insert($records);
        }
    }
}
