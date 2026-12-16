<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Repuestos usados antes del sistema: no tienen lote, así que no tocan inventario ni Finanzas. */
    public function up(): void
    {
        Schema::create('historical_part_usages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_id')->constrained('vehicles')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('item_id')->constrained('items')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('service_order_id')->nullable()->constrained('service_orders')->cascadeOnUpdate()->nullOnDelete();
            $table->decimal('quantity', 12, 3);
            $table->date('used_on');
            $table->string('source_ref', 40)->unique();
            $table->index(['used_on', 'item_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('historical_part_usages');
    }
};
