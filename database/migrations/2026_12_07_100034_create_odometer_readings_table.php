<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('odometer_readings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_id')->constrained('vehicles')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('service_request_id')->nullable()->constrained('service_requests')->cascadeOnUpdate()->restrictOnDelete();
            $table->unsignedInteger('km');
            $table->string('photo_url', 500)->nullable();
            $table->enum('status', ['VALID','SUSPICIOUS','REJECTED']);
            $table->string('justification', 500)->nullable();
            $table->dateTime('date');
            $table->index(['vehicle_id', 'date']);
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('odometer_readings');
    }
};
