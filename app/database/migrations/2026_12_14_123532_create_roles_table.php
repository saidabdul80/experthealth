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
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 32)->unique();
            $table->string('name', 80);
            $table->foreignId('facility_id')->nullable()->constrained('health_facilities')->restrictOnDelete();
            $table->boolean('is_system')->default(false);
            $table->timestamps();
        });

        $now = now();
        DB::table('roles')->insert([
            ['slug' => 'administrator', 'name' => 'Super administrator', 'facility_id' => null, 'is_system' => true, 'created_at' => $now, 'updated_at' => $now],
            ['slug' => 'facility_administrator', 'name' => 'Facility administrator', 'facility_id' => null, 'is_system' => true, 'created_at' => $now, 'updated_at' => $now],
            ['slug' => 'healthcare_staff', 'name' => 'Healthcare staff', 'facility_id' => null, 'is_system' => true, 'created_at' => $now, 'updated_at' => $now],
            ['slug' => 'patient', 'name' => 'Patient', 'facility_id' => null, 'is_system' => true, 'created_at' => $now, 'updated_at' => $now],
        ]);

        Schema::table('users', function (Blueprint $table): void {
            $table->foreign('role')->references('slug')->on('roles')->restrictOnDelete();
        });

        DB::table('role_permissions')->insert([
            'role' => 'facility_administrator',
            'permission' => 'roles.manage',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropForeign(['role']);
        });

        if (Schema::hasTable('role_permissions')) {
            DB::table('role_permissions')->whereIn('role', DB::table('roles')->pluck('slug'))->delete();
        }

        Schema::dropIfExists('roles');
    }
};
