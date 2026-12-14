<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('role_permissions', function (Blueprint $table) {
            $table->id();
            $table->string('role', 32)->index();
            $table->string('permission', 64);
            $table->timestamps();
            $table->unique(['role', 'permission']);
        });

        $now = now();
        $defaults = [
            'facility_administrator' => ['users.manage', 'facilities.manage'],
            'healthcare_staff' => [
                'patients.manage', 'consultations.manage', 'consultations.sign_off',
                'clinical_content.view', 'clinical_content.review',
            ],
            'patient' => ['patient_portal.view'],
        ];

        foreach ($defaults as $role => $permissions) {
            DB::table('role_permissions')->insert(array_map(
                fn (string $permission): array => ['role' => $role, 'permission' => $permission, 'created_at' => $now, 'updated_at' => $now],
                $permissions,
            ));
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('role_permissions');
    }
};
