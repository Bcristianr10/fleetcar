<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    /** Las lecturas ya no esperan aprobación: se guardan siempre y las raras solo avisan. Se suma el horómetro. */
    public function up(): void
    {
        Schema::table('vehicles', function (Blueprint $table) {
            $table->decimal('current_hours', 10, 1)->default(0);
            $table->decimal('average_daily_hours', 6, 2)->default(0);
        });

        Schema::table('odometer_readings', function (Blueprint $table) {
            $table->dropIndex(['status']);
            $table->string('status', 12)->default('VALID')->change();
            $table->unsignedInteger('km')->nullable()->change();
            $table->decimal('hours', 10, 1)->nullable();
            $table->dropColumn('rejection_reason');
            $table->index('status');
        });

        // Las retenidas o rechazadas pasan a válidas; la más reciente de cada equipo manda su lectura.
        $held = DB::table('odometer_readings')->whereIn('status', ['SUSPICIOUS', 'REJECTED'])->orderBy('date')->get();

        foreach ($held as $reading) {
            $latest = DB::table('odometer_readings')->where('vehicle_id', $reading->vehicle_id)->max('date');

            if ($reading->date === $latest && $reading->km !== null) {
                DB::table('vehicles')->where('id', $reading->vehicle_id)->update(['current_km' => $reading->km]);
            }
        }

        DB::table('odometer_readings')->whereIn('status', ['SUSPICIOUS', 'REJECTED'])->update(['status' => 'VALID']);

        $types = DB::table('alert_types')->whereIn('code', ['ODOMETER_PENDING', 'ODOMETER_RESOLVED'])->pluck('id');
        $alerts = DB::table('alerts')->whereIn('alert_type_id', $types)->pluck('id');
        $templates = DB::table('notification_templates')->whereIn('alert_type_id', $types)->pluck('id');

        DB::table('notification_messages')->where(fn ($query) => $query->whereIn('alert_id', $alerts)->orWhereIn('template_id', $templates))->delete();
        DB::table('alerts')->whereIn('id', $alerts)->delete();
        DB::table('notification_templates')->whereIn('id', $templates)->delete();
        DB::table('alert_types')->whereIn('id', $types)->delete();

        Permission::where('name', 'approve-odometer-readings')->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Schema::table('odometer_readings', function (Blueprint $table) {
            $table->dropColumn('hours');
            $table->string('rejection_reason', 500)->nullable();
        });

        Schema::table('vehicles', function (Blueprint $table) {
            $table->dropColumn(['current_hours', 'average_daily_hours']);
        });
    }
};
