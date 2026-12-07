<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('service_order_evidences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_order_id')->constrained('service_orders')->cascadeOnUpdate()->restrictOnDelete();
            $table->enum('type', ['BEFORE','AFTER','REMOVED_PART','ODOMETER','OTHER']);
            $table->string('file_url', 500);
            $table->decimal('latitude', 9, 6)->nullable();
            $table->decimal('longitude', 9, 6)->nullable();
            $table->dateTime('device_date');
            $table->index(['service_order_id', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_order_evidences');
    }
};
