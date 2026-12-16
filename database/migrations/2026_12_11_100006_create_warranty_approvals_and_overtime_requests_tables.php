<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('warranty_approvals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_id')->constrained('vehicles')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('requested_by_id')->constrained('users')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('resolved_by_id')->nullable()->constrained('users')->cascadeOnUpdate()->restrictOnDelete();
            // La orden que usó la aprobación; cada una sirve una sola vez.
            $table->foreignId('service_request_id')->nullable()->constrained('service_requests')->cascadeOnUpdate()->restrictOnDelete();
            $table->string('status', 10);
            $table->string('reason', 500);
            $table->string('rejection_reason', 500)->nullable();
            $table->dateTime('requested_at');
            $table->dateTime('resolved_at')->nullable();
            $table->index(['status', 'vehicle_id']);
        });

        // Fase 2: estructura lista, todavía sin pantallas.
        Schema::create('overtime_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_order_id')->constrained('service_orders')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('approved_by_id')->nullable()->constrained('users')->cascadeOnUpdate()->restrictOnDelete();
            $table->dateTime('started_at');
            $table->dateTime('finished_at');
            $table->string('reason', 500);
            $table->string('status', 10);
            $table->dateTime('resolved_at')->nullable();
            $table->index(['status', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('overtime_requests');
        Schema::dropIfExists('warranty_approvals');
    }
};
