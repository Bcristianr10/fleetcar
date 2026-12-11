<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('maintenance_plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_id')->constrained('vehicles')->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignId('job_type_id')->constrained('job_types')->cascadeOnUpdate()->restrictOnDelete();
            $table->unsignedInteger('interval_days')->nullable();
            $table->unsignedInteger('interval_meter')->nullable();
            $table->date('last_done_on')->nullable();
            $table->unsignedInteger('last_done_meter')->nullable();
            $table->date('next_due_on')->nullable();
            $table->boolean('active')->default(true);
            $table->unique(['vehicle_id', 'job_type_id']);
            $table->index(['active', 'next_due_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('maintenance_plans');
    }
};
