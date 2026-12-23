<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Ficha técnica: el número de chasis pasa a ser el VIN y se suman número de motor y modelo. */
    public function up(): void
    {
        Schema::table('vehicles', function (Blueprint $table) {
            $table->renameColumn('chassis_number', 'vin');
            $table->string('engine_number', 40)->nullable();
            $table->string('model', 60)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('vehicles', function (Blueprint $table) {
            $table->dropColumn(['engine_number', 'model']);
            $table->renameColumn('vin', 'chassis_number');
        });
    }
};
