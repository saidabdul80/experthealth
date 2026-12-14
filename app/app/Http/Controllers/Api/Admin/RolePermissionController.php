<?php

namespace App\Http\Controllers\Api\Admin;

use App\Enums\RolePermissionKey;
use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\RolePermission;
use App\Models\User;
use App\Services\Access\RoleAccess;
use App\Services\AuditLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class RolePermissionController extends Controller
{
    public function __construct(private readonly RoleAccess $access, private readonly AuditLogger $audit) {}

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $grantable = $this->access->grantablePermissions($user);
        $grantableValues = array_map(fn (RolePermissionKey $permission): string => $permission->value, $grantable);

        return response()->json(['data' => [
            'roles' => $this->access->visibleRoles($user)->map(fn (Role $role): array => [
                'value' => $role->slug,
                'label' => $role->name,
                'description' => $role->description,
                'facility_id' => $role->facility_id,
                'facility_name' => $role->facility?->name,
                'is_system' => $role->is_system,
                'editable' => $this->access->canEdit($user, $role),
                'deletable' => $this->access->canEdit($user, $role) && ! $role->is_system && $role->users_count === 0,
                'users_count' => $role->users_count,
                'permissions' => $this->access->permissionsOf($role),
            ])->values(),
            'permissions' => array_map(fn (RolePermissionKey $permission): array => [
                'value' => $permission->value,
                'label' => $permission->label(),
                'description' => $permission->description(),
                'group' => $permission->group(),
                'requires' => array_map(fn (RolePermissionKey $required): string => $required->value, $permission->requires()),
                'needs_verified_clinician' => $permission->needsVerifiedClinician(),
            ], $grantable),
            'templates' => collect((array) config('roles.templates'))
                ->filter(fn (array $template): bool => array_diff($template['permissions'], $grantableValues) === [])
                ->values(),
        ]]);
    }

    public function store(Request $request): JsonResponse
    {
        $user = $request->user();
        $data = $request->validate([
            ...$this->rules($user),
            'facility_id' => ['nullable', 'integer', Rule::exists('health_facilities', 'id')->where('active', true)],
        ]);
        $facilityId = $user->isAdministrator() ? ($data['facility_id'] ?? null) : $user->facility_id;
        abort_if($facilityId === null && ! $user->isAdministrator(), 403);
        $this->ensureUniqueName($data['name'], $facilityId);
        $permissions = RolePermissionKey::withRequirements($data['permissions']);

        $role = DB::transaction(function () use ($data, $facilityId, $permissions): Role {
            $role = Role::create([
                'slug' => (trim(Str::limit(Str::slug($data['name'], '_'), 24, ''), '_') ?: 'role').'_'.Str::lower(Str::random(6)),
                'name' => $data['name'],
                'description' => $data['description'] ?? null,
                'facility_id' => $facilityId,
                'is_system' => false,
            ]);
            $this->syncPermissions($role, $permissions);

            return $role;
        });
        $this->audit->record($user, 'role.created', $role, ['facility_id' => $role->facility_id, 'permissions' => $permissions]);

        return $this->index($request)->setStatusCode(201);
    }

    public function update(Request $request, string $role): JsonResponse
    {
        $selected = Role::query()->where('slug', $role)->firstOrFail();
        abort_unless($this->access->canEdit($request->user(), $selected), 403, 'You cannot change this role.');

        $data = $request->validate($this->rules($request->user()));
        $this->ensureUniqueName($data['name'], $selected->facility_id, $selected->id);
        $permissions = RolePermissionKey::withRequirements($data['permissions']);

        DB::transaction(function () use ($selected, $data, $permissions): void {
            $selected->update(['name' => $data['name'], 'description' => $data['description'] ?? null]);
            $this->syncPermissions($selected, $permissions);
        });
        $this->audit->record($request->user(), 'role.updated', $selected, ['permissions' => $permissions]);

        return $this->index($request);
    }

    public function destroy(Request $request, string $role): JsonResponse
    {
        $selected = Role::query()->where('slug', $role)->firstOrFail();
        abort_unless(! $selected->is_system, 403, 'Built-in roles cannot be deleted.');
        abort_unless($this->access->canEdit($request->user(), $selected), 403, 'You cannot change this role.');
        abort_if($selected->users()->exists(), 422, 'Move everyone to another role before deleting this one.');

        DB::transaction(function () use ($selected): void {
            $selected->permissions()->delete();
            $selected->delete();
        });
        $this->audit->record($request->user(), 'role.deleted', 'Role', ['role' => $selected->slug, 'facility_id' => $selected->facility_id]);

        return $this->index($request);
    }

    /**
     * @return array<string, list<mixed>>
     */
    private function rules(User $user): array
    {
        $grantable = array_map(fn (RolePermissionKey $permission): string => $permission->value, $this->access->grantablePermissions($user));

        return [
            'name' => ['required', 'string', 'min:2', 'max:80'],
            'description' => ['nullable', 'string', 'max:255'],
            'permissions' => ['present', 'array', 'list'],
            'permissions.*' => ['required', 'string', 'distinct', Rule::in($grantable)],
        ];
    }

    private function ensureUniqueName(string $name, ?int $facilityId, ?int $ignoreId = null): void
    {
        $exists = Role::query()
            ->where('name', $name)
            ->when($facilityId === null, fn (Builder $query): Builder => $query->whereNull('facility_id'), fn (Builder $query): Builder => $query->where('facility_id', $facilityId))
            ->when($ignoreId !== null, fn (Builder $query): Builder => $query->whereKeyNot($ignoreId))
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages(['name' => 'Another role here already has this name.']);
        }
    }

    /**
     * @param  list<string>  $permissions
     */
    private function syncPermissions(Role $role, array $permissions): void
    {
        $role->permissions()->delete();
        $now = now();

        RolePermission::query()->insert(array_map(fn (string $permission): array => [
            'role' => $role->slug,
            'permission' => $permission,
            'created_at' => $now,
            'updated_at' => $now,
        ], $permissions));
    }
}
