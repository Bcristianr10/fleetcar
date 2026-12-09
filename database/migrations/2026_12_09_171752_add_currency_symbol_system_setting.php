<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('system_settings')->insertOrIgnore([
            'key' => 'currency_symbol',
            'value' => '$',
            'description' => 'Currency symbol shown next to every money value',
        ]);
    }

    public function down(): void
    {
        DB::table('system_settings')->where('key', 'currency_symbol')->delete();
    }
};
