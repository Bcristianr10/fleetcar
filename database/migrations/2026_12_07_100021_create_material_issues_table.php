<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('material_issues', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_order_id')->constrained('service_orders')->cascadeOnUpdate()->restrictOnDelete();
            $table->dateTime('date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('material_issues');
    }
};
