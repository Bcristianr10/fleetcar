<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vehicles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnUpdate()->restrictOnDelete();
            $table->string('plate', 15);
            $table->unsignedInteger('current_km');
            $table->decimal('average_daily_km', 8, 2)->nullable();
            $table->date('warranty_until_date')->nullable();
            $table->unsignedInteger('warranty_until_km')->nullable();
            $table->unique('plate');
            $table->index(['company_id', 'current_km']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicles');
    }
};
