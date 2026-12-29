<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** El inventario ya no maneja vencimientos: se quitan las fechas del lote y la alerta que las vigilaba. */
    public function up(): void
    {
        $type = DB::table('alert_types')->where('code', 'BATCH_EXPIRATION')->value('id');

        if ($type !== null) {
            $alerts = DB::table('alerts')->where('alert_type_id', $type)->pluck('id');
            $templates = DB::table('notification_templates')->where('alert_type_id', $type)->pluck('id');

            DB::table('notification_messages')->where(fn ($query) => $query->whereIn('alert_id', $alerts)->orWhereIn('template_id', $templates))->delete();
            DB::table('alerts')->whereIn('id', $alerts)->delete();
            DB::table('notification_templates')->whereIn('id', $templates)->delete();
            DB::table('alert_types')->where('id', $type)->delete();
        }

        Schema::table('batches', function (Blueprint $table) {
            $table->dropIndex(['expires_on']);
            $table->dropColumn(['manufactured_on', 'expires_on']);
        });
    }

    public function down(): void
    {
        Schema::table('batches', function (Blueprint $table) {
            $table->date('manufactured_on')->nullable();
            $table->date('expires_on')->nullable()->index();
        });
    }
};
