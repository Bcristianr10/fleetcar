<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('indicator_values', function (Blueprint $table) {
            $table->id();
            $table->foreignId('indicator_id')->constrained('indicators')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('workshop_id')->nullable()->constrained('workshops')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('company_id')->nullable()->constrained('companies')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('vehicle_id')->nullable()->constrained('vehicles')->cascadeOnUpdate()->restrictOnDelete();
            $table->date('period');
            $table->decimal('value', 14, 2);
            $table->index(['indicator_id', 'period']);
            $table->unique(['indicator_id', 'period', 'workshop_id', 'company_id', 'vehicle_id'], 'indicator_values_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('indicator_values');
    }
};
