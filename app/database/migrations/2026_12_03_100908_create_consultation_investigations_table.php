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
        Schema::create('consultation_investigations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('consultation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('investigation_id')->constrained()->restrictOnDelete();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 16)->default('requested');
            $table->string('result')->nullable();
            $table->decimal('result_value', 12, 3)->nullable();
            $table->string('unit', 32)->nullable();
            $table->string('reference_range', 64)->nullable();
            $table->timestamp('recorded_at')->nullable();
            $table->timestamps();
            $table->index(['consultation_id', 'investigation_id'], 'consultation_investigations_lookup_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('consultation_investigations');
    }
};
