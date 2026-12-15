<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /** Apagado: por ahora el mantenimiento se calcula solo por días. */
    public function up(): void
    {
        DB::table('system_settings')->insertOrIgnore([
            'key' => 'maintenance_by_usage',
            'value' => '0',
            'description' => 'Also schedule maintenance by kilometers or hours of use (off: by days only)',
        ]);
    }

    public function down(): void
    {
        DB::table('system_settings')->where('key', 'maintenance_by_usage')->delete();
    }
};
