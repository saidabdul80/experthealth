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
        Schema::table('ai_assessments', function (Blueprint $table) {
            $table->string('scope', 16)->nullable()->after('structured_output');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('ai_assessments', function (Blueprint $table) {
            $table->dropColumn('scope');
        });
    }
};
