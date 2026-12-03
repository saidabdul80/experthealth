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
        Schema::create('diagnosis_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('disease_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('rule_key', 64);
            $table->unsignedInteger('version')->default(1);
            $table->string('category', 16)->default('diagnostic');
            $table->string('name');
            $table->json('conditions');
            $table->json('output');
            $table->unsignedSmallInteger('priority')->default(100);
            $table->string('status', 16)->default('draft');
            $table->string('source_reference', 500)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->string('review_notes', 1000)->nullable();
            $table->timestamps();
            $table->unique(['rule_key', 'version']);
            $table->index(['status', 'priority']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('diagnosis_rules');
    }
};
