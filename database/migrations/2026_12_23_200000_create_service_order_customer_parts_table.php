<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('service_order_customer_parts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_order_id')->constrained('service_orders')->cascadeOnUpdate()->restrictOnDelete();
            $table->string('description', 150);
            $table->decimal('quantity', 12, 3);
            $table->string('unit', 20)->nullable();
            $table->foreignId('registered_by_id')->constrained('users')->cascadeOnUpdate()->restrictOnDelete();
            $table->dateTime('registered_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_order_customer_parts');
    }
};
