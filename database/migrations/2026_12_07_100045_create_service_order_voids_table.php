<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('service_order_voids', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_order_id')->constrained('service_orders')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('requested_by_id')->constrained('users')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('authorized_by_id')->nullable()->constrained('users')->cascadeOnUpdate()->restrictOnDelete();
            $table->string('reason', 500);
            $table->enum('status', ['REQUESTED','AUTHORIZED','REJECTED']);
            $table->dateTime('requested_at');
            $table->dateTime('resolved_at')->nullable();
            $table->index(['service_order_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_order_voids');
    }
};
