<?php

namespace App\Http\Controllers\Api\Admin;

use App\Enums\RolePermissionKey;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\UserRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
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
    public function __construct(private readonly AuditLogger $audit) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'role' => ['nullable', Rule::enum(UserRole::class)],
        ]);
        $search = trim((string) ($filters['search'] ?? ''));

        $query = User::query();
        if (! $request->user()->isAdministrator()) {
            $query->where('facility_id', $request->user()->facility_id)
                ->whereNotIn('role', [UserRole::Administrator->value, UserRole::FacilityAdministrator->value]);
        }

        return UserResource::collection($query
            ->with('facility')
            ->when($filters['role'] ?? null, fn (Builder $query, string $role): Builder => $query->where('role', $role))
            ->when($search !== '', fn (Builder $query): Builder => $query->whereAny(['name', 'email'], 'like', '%'.addcslashes($search, '%_\\').'%'))
            ->orderBy('name')
            ->orderBy('id')
            ->paginate(15)
            ->withQueryString());
    }

    public function store(UserRequest $request): JsonResponse
    {
        abort_unless($request->user()->isAdministrator() || (
            $request->validated('role') === UserRole::HealthcareStaff->value
            && (int) $request->validated('facility_id') === $request->user()->facility_id
        ), 403);

        $temporaryPassword = Str::password(14, symbols: false);

        $user = User::create([
            ...$this->attributes($request),
            'password' => $temporaryPassword,
            'password_change_required' => true,
        ]);

        $this->audit->record($request->user(), 'user.created', $user, ['role' => $user->role->value]);

        return (new UserResource($user->load('facility')))
            ->additional(['temporary_password' => $temporaryPassword])
            ->response()
            ->setStatusCode(201);
    }

    public function show(Request $request, User $user): UserResource
    {
        $actor = $request->user();
        abort_unless($this->canManageUser($actor, $user), 403);
        abort_unless(! $user->isFacilityAdministrator() || $actor->isAdministrator(), 403);

        return new UserResource($user->load('facility'));
    }

    public function update(UserRequest $request, User $user): UserResource
    {
        abort_unless($this->canManageUser($request->user(), $user), 403);
        abort_unless(! $user->isFacilityAdministrator() || $request->user()->isAdministrator(), 403);
        abort_unless($request->user()->isAdministrator() || $user->facility_id === $request->user()->facility_id, 403);
        abort_unless($request->user()->isAdministrator() || (
            $request->validated('role') === UserRole::HealthcareStaff->value
            && (int) $request->validated('facility_id') === $request->user()->facility_id
        ), 403);

        if ($user->isPatient()) {
            throw ValidationException::withMessages(['role' => 'Patient accounts are managed from the patient record.']);
        }

        $attributes = $this->attributes($request);

        if ($user->is($request->user()) && ($attributes['role'] !== $user->role->value || ! $attributes['active'])) {
            throw ValidationException::withMessages(['role' => 'You cannot change your own role or deactivate yourself.']);
        }

        $user->update($attributes);
        $this->audit->record($request->user(), 'user.updated', $user, [
            'fields' => array_values(array_diff(array_keys($user->getChanges()), ['updated_at'])),
        ]);

        return new UserResource($user->load('facility'));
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

        return new UserResource($user->load('facility'));
    }

    /**
     * @return array<string, mixed>
     */
    private function attributes(UserRequest $request): array
    {
        $data = $request->validated();

        if ($data['role'] === UserRole::Administrator->value) {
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
}
