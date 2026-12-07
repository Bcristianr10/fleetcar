<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('part_alerts', function (Blueprint $table) {
            $table->foreignId('alert_id')->constrained('alerts')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('vehicle_id')->constrained('vehicles')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('material_issue_line_id')->constrained('material_issue_lines')->cascadeOnUpdate()->restrictOnDelete();
            $table->date('installed_on');
            $table->unsignedInteger('base_km');
            $table->unsignedInteger('target_km')->nullable();
            $table->enum('criterion', ['MILEAGE','DAYS','BOTH'])->nullable();
            $table->primary('alert_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('part_alerts');
    }
};
