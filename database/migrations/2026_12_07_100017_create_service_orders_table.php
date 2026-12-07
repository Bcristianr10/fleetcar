<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('service_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_request_id')->constrained('service_requests')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('workshop_id')->constrained('workshops')->cascadeOnUpdate()->restrictOnDelete();
            $table->enum('status', ['OPEN','IN_PROGRESS','PAUSED','CLOSED','VOIDED']);
            $table->dateTime('started_at')->nullable();
            $table->dateTime('finished_at')->nullable();
            $table->decimal('total_cost', 14, 2);
            $table->unsignedInteger('estimated_minutes')->nullable();
            $table->unsignedInteger('net_minutes')->nullable();
            $table->text('diagnosis')->nullable();
            $table->text('notes')->nullable();
            $table->unique('service_request_id');
            $table->index(['status', 'workshop_id']);
            $table->index(['company_id', 'started_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_orders');
    }
};
