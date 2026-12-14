<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vehicles', function (Blueprint $table): void {
            $table->string('operational_status', 15)->default('OPERATIVE')->index();
            $table->string('engine_type', 20)->nullable();
            $table->string('chassis_number', 20)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('vehicles', function (Blueprint $table): void {
            $table->dropIndex(['operational_status']);
            $table->dropColumn(['operational_status', 'engine_type', 'chassis_number']);
        });
    }
};
