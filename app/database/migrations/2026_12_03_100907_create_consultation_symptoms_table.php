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
        Schema::create('consultation_symptoms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('consultation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('symptom_id')->constrained()->restrictOnDelete();
            $table->string('presence', 16)->default('unknown');
            $table->unsignedInteger('duration_days')->nullable();
            $table->string('duration', 64)->nullable();
            $table->string('severity', 16)->nullable();
            $table->string('notes', 500)->nullable();
            $table->timestamps();
            $table->unique(['consultation_id', 'symptom_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('consultation_symptoms');
    }
};
