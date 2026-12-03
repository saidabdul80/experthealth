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
        Schema::create('rule_matches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('consultation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('diagnosis_rule_id')->constrained()->restrictOnDelete();
            $table->foreignId('assessment_id')->nullable()->constrained('ai_assessments')->nullOnDelete();
            $table->json('evidence');
            $table->string('outcome', 16);
            $table->timestamps();
            $table->index(['consultation_id', 'assessment_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('rule_matches');
    }
};
