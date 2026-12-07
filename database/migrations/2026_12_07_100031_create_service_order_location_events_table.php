<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('service_order_location_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_order_id')->constrained('service_orders')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('pause_id')->nullable()->constrained('pauses')->cascadeOnUpdate()->restrictOnDelete();
            $table->enum('action', ['START','PAUSE','RESUME','FINISH']);
            $table->decimal('latitude', 9, 6);
            $table->decimal('longitude', 9, 6);
            $table->decimal('accuracy_meters', 8, 2)->nullable();
            $table->decimal('distance_meters', 10, 2)->nullable();
            $table->enum('result', ['INSIDE','TOLERANCE','OUTSIDE','NOT_VALIDATED']);
            $table->string('comment', 500)->nullable();
            $table->dateTime('device_date');
            $table->dateTime('server_date');
            $table->index(['service_order_id', 'server_date']);
            $table->index('result');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_order_location_events');
    }
};
