<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('service_requests', function (Blueprint $table) {
            $table->boolean('is_retroactive')->default(false);
            $table->foreignId('recorded_by_id')->nullable()->constrained('users')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('maintenance_plan_id')->nullable()->constrained('maintenance_plans')->cascadeOnUpdate()->nullOnDelete();
        });

        Schema::table('service_orders', function (Blueprint $table) {
            $table->string('site', 10)->default('WORKSHOP');
            $table->decimal('hourly_cost_applied', 14, 2)->nullable();
            $table->decimal('internal_labor_cost', 14, 2)->nullable();
            $table->string('delivered_to', 150)->nullable();
        });

        Schema::table('indicator_values', fn (Blueprint $table) => $table->string('vehicle_category', 20)->nullable());

        // Se suman las acciones OPEN y CLOSE: el enum pasa a texto.
        Schema::table('service_order_location_events', fn (Blueprint $table) => $table->string('action', 10)->change());
    }

    public function down(): void
    {
        Schema::table('service_requests', function (Blueprint $table) {
            $table->dropConstrainedForeignId('recorded_by_id');
            $table->dropConstrainedForeignId('maintenance_plan_id');
            $table->dropColumn('is_retroactive');
        });
        Schema::table('service_orders', fn (Blueprint $table) => $table->dropColumn(['site', 'hourly_cost_applied', 'internal_labor_cost', 'delivered_to']));
        Schema::table('indicator_values', fn (Blueprint $table) => $table->dropColumn('vehicle_category'));
    }
};
