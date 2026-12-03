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
        Schema::create('ai_assessments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('consultation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('idempotency_key', 64)->nullable();
            $table->string('request_hash', 64)->nullable();
            $table->string('model', 64)->nullable();
            $table->string('prompt_version', 32);
            $table->string('input_hash', 64)->nullable();
            $table->json('structured_output')->nullable();
            $table->string('status', 16)->default('pending');
            $table->string('failure_code', 64)->nullable();
            $table->string('urgency', 24)->default('undetermined');
            $table->json('safety_alerts')->nullable();
            $table->json('rule_references')->nullable();
            $table->json('context_references')->nullable();
            $table->unsignedInteger('input_tokens')->nullable();
            $table->unsignedInteger('output_tokens')->nullable();
            $table->unsignedInteger('latency_ms')->nullable();
            $table->boolean('is_demo_fixture')->default(false);
            $table->timestamps();
            $table->unique(['consultation_id', 'idempotency_key']);
            $table->index(['status', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ai_assessments');
    }
};
