<?php

namespace App\Http\Controllers\Api\Admin;

use App\Enums\RolePermissionKey;
use App\Http\Controllers\Controller;
use App\Http\Requests\UserRequest;
use App\Http\Resources\UserResource;
use App\Models\Role;
use App\Models\User;
use App\Services\Access\RoleAccess;
use App\Services\AuditLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class UserController extends Controller
{
    public function __construct(private readonly AuditLogger $audit, private readonly RoleAccess $access) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'role' => ['nullable', 'string', Rule::exists('roles', 'slug')],
            'status' => ['nullable', Rule::in(['active', 'inactive'])],
            'facility_id' => ['nullable', 'integer'],
        ]);
        $search = trim((string) ($filters['search'] ?? ''));

        $query = User::query();
        if (! $request->user()->isAdministrator()) {
            $query->where('facility_id', $request->user()->facility_id)
                ->whereNotIn('role', ['administrator', 'facility_administrator']);
        }

        return UserResource::collection($query
            ->with(['facility', 'roleDefinition'])
            ->when($filters['role'] ?? null, fn (Builder $query, string $role): Builder => $query->where('role', $role))
            ->when($filters['status'] ?? null, fn (Builder $query, string $status): Builder => $query->where('active', $status === 'active'))
            ->when($filters['facility_id'] ?? null, fn (Builder $query, int|string $facility): Builder => $query->where('facility_id', (int) $facility))
            ->when($search !== '', fn (Builder $query): Builder => $query->whereAny(['name', 'email'], 'like', '%'.addcslashes($search, '%_\\').'%'))
            ->orderBy('name')
            ->orderBy('id')
            ->paginate(15)
            ->withQueryString());
    }

    public function store(UserRequest $request): JsonResponse
    {
        $this->authorizeRoleAssignment($request->user(), $request->validated());

        $temporaryPassword = Str::password(14, symbols: false);

        $user = User::create([
            ...$this->attributes($request),
            'password' => $temporaryPassword,
            'password_change_required' => true,
        ]);

        $this->audit->record($request->user(), 'user.created', $user, ['role' => $user->role]);

        return (new UserResource($user->load(['facility', 'roleDefinition'])))
            ->additional(['temporary_password' => $temporaryPassword])
            ->response()
            ->setStatusCode(201);
    }

    public function show(Request $request, User $user): UserResource
    {
        $actor = $request->user();
        abort_unless($this->canManageUser($actor, $user), 403);
        abort_unless(! $user->isFacilityAdministrator() || $actor->isAdministrator(), 403);

        return new UserResource($user->load(['facility', 'roleDefinition']));
    }

    public function update(UserRequest $request, User $user): UserResource
    {
        abort_unless($this->canManageUser($request->user(), $user), 403);
        abort_unless(! $user->isFacilityAdministrator() || $request->user()->isAdministrator(), 403);
        $this->authorizeRoleAssignment($request->user(), $request->validated());

        if ($user->isPatient()) {
            throw ValidationException::withMessages(['role' => 'Patient accounts are managed from the patient record.']);
        }

        $attributes = $this->attributes($request);

        if ($user->is($request->user()) && ($attributes['role'] !== $user->role || ! $attributes['active'])) {
            throw ValidationException::withMessages(['role' => 'You cannot change your own role or deactivate yourself.']);
        }

        $user->update($attributes);
        $this->audit->record($request->user(), 'user.updated', $user, [
            'fields' => array_values(array_diff(array_keys($user->getChanges()), ['updated_at'])),
        ]);

        return new UserResource($user->load(['facility', 'roleDefinition']));
    }

    /**
     * Accounts are deactivated, never deleted, so clinical records keep their author.
     */
    public function destroy(Request $request, User $user): UserResource
    {
        abort_unless($this->canManageUser($request->user(), $user), 403);
        abort_unless(! $user->isFacilityAdministrator() || $request->user()->isAdministrator(), 403);
        abort_unless($request->user()->isAdministrator() || $user->facility_id === $request->user()->facility_id, 403);

        if ($user->is($request->user())) {
            throw ValidationException::withMessages(['user' => 'You cannot deactivate yourself.']);
        }

        $user->update(['active' => false]);
        $this->audit->record($request->user(), 'user.deactivated', $user);

        return new UserResource($user->load(['facility', 'roleDefinition']));
    }

    /**
     * Gives the person a new temporary password, which they must change when
     * they next sign in. Their other sessions end.
     */
    public function resetPassword(Request $request, User $user): JsonResponse
    {
        abort_unless($this->canManageUser($request->user(), $user), 403);

        if ($user->is($request->user())) {
            throw ValidationException::withMessages(['user' => 'Change your own password from your account page.']);
        }

        if ($user->isPatient()) {
            throw ValidationException::withMessages(['user' => 'Reset a patient\'s password from their patient record.']);
        }

        $temporaryPassword = Str::password(14, symbols: false);
        $user->forceFill([
            'password' => $temporaryPassword,
            'password_change_required' => true,
            'remember_token' => Str::random(60),
        ])->save();
        $user->endSessions();
        $this->audit->record($request->user(), 'user.password_reset', $user);

        return (new UserResource($user->load(['facility', 'roleDefinition'])))
            ->additional(['temporary_password' => $temporaryPassword])
            ->response();
    }

    /**
     * @return array<string, mixed>
     */
    private function attributes(UserRequest $request): array
    {
        $data = $request->validated();

        if ($data['role'] === 'administrator') {
            $data['facility_id'] = null;
        }

        return $data;
    }

    private function canManageUser(User $actor, User $user): bool
    {
        if ($actor->isAdministrator()) {
            return ! $user->isAdministrator() || $actor->is($user);
        }

        return $actor->hasPermission(RolePermissionKey::ManageUsers)
            && $actor->belongsToFacility($user->facility_id)
            && ! $user->isAdministrator()
            && ! $user->isFacilityAdministrator();
    }

    /** @param array<string, mixed> $data */
    private function authorizeRoleAssignment(User $actor, array $data): void
    {
        $role = Role::query()->with('permissions')->where('slug', $data['role'])->firstOrFail();
        $facilityId = $data['facility_id'] === null ? null : (int) $data['facility_id'];

        abort_unless($this->access->canAssign($actor, $role), 403, 'You cannot give this role.');
        abort_unless($actor->isAdministrator() || $facilityId === $actor->facility_id, 403, 'You can only add people to your own facility.');

        if ($role->facility_id !== null && $role->facility_id !== $facilityId) {
            throw ValidationException::withMessages(['facility_id' => "The {$role->name} role belongs to {$role->facility?->name}. Choose that facility or another role."]);
        }
    }
}
