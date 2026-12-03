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
        Schema::create('clinical_diagnoses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('consultation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('disease_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('diagnosis_text');
            $table->foreignId('ai_assessment_id')->nullable()->constrained()->nullOnDelete();
            $table->string('review_decision', 16);
            $table->text('reasoning')->nullable();
            $table->text('management_plan')->nullable();
            $table->text('referral')->nullable();
            $table->text('approved_advice')->nullable();
            $table->foreignId('reviewed_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('reviewed_at');
            $table->timestamp('released_at')->nullable();
            $table->foreignId('released_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('amends_id')->nullable()->constrained('clinical_diagnoses')->nullOnDelete();
            $table->string('amendment_reason', 1000)->nullable();
            $table->timestamps();
            $table->index(['consultation_id', 'id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('clinical_diagnoses');
    }
};
