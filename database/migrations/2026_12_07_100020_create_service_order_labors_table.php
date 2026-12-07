<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('service_order_labors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_order_id')->constrained('service_orders')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('job_type_id')->constrained('job_types')->cascadeOnUpdate()->restrictOnDelete();
            $table->decimal('applied_rate', 14, 2);
            $table->string('note', 500)->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_order_labors');
    }
};
