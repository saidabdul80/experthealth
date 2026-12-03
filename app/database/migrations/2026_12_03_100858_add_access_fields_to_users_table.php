<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 32)->default('healthcare_staff')->index();
            $table->foreignId('facility_id')->nullable()->constrained('health_facilities')->restrictOnDelete();
            $table->boolean('can_sign_off')->default(false);
            $table->boolean('active')->default(true);
            $table->boolean('password_change_required')->default(false);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('facility_id');
            $table->dropIndex(['role']);
            $table->dropColumn(['role', 'can_sign_off', 'active', 'password_change_required']);
        });
    }
};
