<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Roles get a plain description of who they are for. Staff without clinical
     * sign-off no longer open the content library: reviewers and authors do.
     */
    public function up(): void
    {
        Schema::table('roles', function (Blueprint $table): void {
            $table->string('description', 255)->nullable()->after('name');
        });

        $descriptions = [
            'administrator' => 'Runs the whole system: facilities, users, roles, the clinical catalogue, rules and reference documents. Cannot open patient records.',
            'facility_administrator' => 'Runs one facility: its staff accounts, roles and details, reports and audit log. Cannot open patient records.',
            'healthcare_staff' => 'Registers patients and records visits. Staff marked as verified clinicians also complete and release visits and review clinical content.',
            'patient' => 'Reads their own released visit summaries in the patient portal.',
        ];

        foreach ($descriptions as $slug => $description) {
            DB::table('roles')->where('slug', $slug)->whereNull('description')->update(['description' => $description]);
        }

        DB::table('role_permissions')
            ->where('role', 'healthcare_staff')
            ->where('permission', 'clinical_content.view')
            ->delete();
    }

    public function down(): void
    {
        Schema::table('roles', function (Blueprint $table): void {
            $table->dropColumn('description');
        });
    }
};
