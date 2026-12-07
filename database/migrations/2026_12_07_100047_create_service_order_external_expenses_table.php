<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('service_order_external_expenses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_order_id')->constrained('service_orders')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('supplier_id')->nullable()->constrained('suppliers')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('registered_by_id')->constrained('users')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('resolved_by_id')->nullable()->constrained('users')->cascadeOnUpdate()->restrictOnDelete();
            $table->string('description', 500);
            $table->decimal('amount', 14, 2);
            $table->string('invoice_number', 60)->nullable();
            $table->string('file_url', 500)->nullable();
            $table->enum('status', ['PENDING', 'APPROVED', 'REJECTED']);
            $table->string('rejection_reason', 500)->nullable();
            $table->dateTime('registered_at');
            $table->dateTime('resolved_at')->nullable();
            $table->index(['service_order_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_order_external_expenses');
    }
};
