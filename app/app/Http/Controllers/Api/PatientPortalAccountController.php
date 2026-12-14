<?php

namespace App\Http\Controllers\Api;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Patient;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PatientPortalAccountController extends Controller
{
    /**
     * Creates the patient's own read-only account. The temporary password is
     * returned once and must be changed at first sign-in.
     */
    public function store(Request $request, Patient $patient, AuditLogger $audit): JsonResponse
    {
        Gate::authorize('update', $patient);

        $data = $request->validate([
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
        ]);

        if ($patient->user_id !== null) {
            throw ValidationException::withMessages(['email' => 'This patient already has a portal account.']);
        }

        $temporaryPassword = Str::password(14, symbols: false);

        $user = DB::transaction(function () use ($patient, $data, $temporaryPassword): User {
            $user = User::create([
                'name' => $patient->name,
                'email' => $data['email'],
                'password' => $temporaryPassword,
                'role' => UserRole::Patient->value,
                'active' => true,
                'password_change_required' => true,
            ]);

            $patient->update(['user_id' => $user->id]);

            return $user;
        });

        $audit->record($request->user(), 'patient.portal_account_created', $patient);

        return response()->json(['data' => ['email' => $user->email, 'temporary_password' => $temporaryPassword]], 201);
    }
}
