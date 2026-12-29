<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Planes por horas de motor, avisos con anticipación configurable y último/próximo servicio del equipo. */
    public function up(): void
    {
        Schema::table('maintenance_plans', function (Blueprint $table) {
            $table->unsignedInteger('interval_hours')->nullable();
            $table->decimal('last_done_hours', 10, 1)->nullable();
            $table->unsignedInteger('warn_hours')->nullable();
            $table->unsignedInteger('warn_km')->nullable();
            $table->unsignedInteger('warn_days')->nullable();
        });

        Schema::table('vehicles', function (Blueprint $table) {
            $table->date('last_service_on')->nullable();
            $table->unsignedInteger('last_service_km')->nullable();
            $table->decimal('last_service_hours', 10, 1)->nullable();
            $table->date('next_service_on')->nullable();
        });

        foreach ([
            'maintenance_warn_hours' => ['30', 'Hours before the service limit to raise the early warning'],
            'maintenance_warn_km' => ['1000', 'Kilometers before the service limit to raise the early warning'],
            'maintenance_warn_days' => ['7', 'Days before the service date to raise the early warning'],
        ] as $key => [$value, $description]) {
            DB::table('system_settings')->insertOrIgnore(['key' => $key, 'value' => $value, 'description' => $description]);
        }

        // Las mulas se programan por horas, kilómetros o días: lo que llegue primero.
        DB::table('system_settings')->where('key', 'maintenance_by_usage')->update(['value' => '1']);

        // Lo que ya se hizo queda como último servicio del equipo.
        foreach (DB::table('maintenance_plans')->whereNotNull('vehicle_id')->whereNotNull('last_done_on')->orderBy('last_done_on')->get() as $plan) {
            DB::table('vehicles')->where('id', $plan->vehicle_id)->update(['last_service_on' => $plan->last_done_on, 'last_service_km' => $plan->last_done_meter]);
        }
    }

    public function down(): void
    {
        Schema::table('vehicles', function (Blueprint $table) {
            $table->dropColumn(['last_service_on', 'last_service_km', 'last_service_hours', 'next_service_on']);
        });

        Schema::table('maintenance_plans', function (Blueprint $table) {
            $table->dropColumn(['interval_hours', 'last_done_hours', 'warn_hours', 'warn_km', 'warn_days']);
        });

        DB::table('system_settings')->whereIn('key', ['maintenance_warn_hours', 'maintenance_warn_km', 'maintenance_warn_days'])->delete();
    }
};
