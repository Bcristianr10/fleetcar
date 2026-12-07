<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('service_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_id')->constrained('vehicles')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('mechanic_id')->constrained('users')->cascadeOnUpdate()->restrictOnDelete();
            $table->enum('type', ['PREVENTIVE','CORRECTIVE']);
            $table->unsignedInteger('mileage');
            $table->boolean('under_warranty')->default(false);
            $table->dateTime('date');
            $table->index(['vehicle_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_requests');
    }
};
