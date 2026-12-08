<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('service_order_voids', fn (Blueprint $table) => $table->string('rejection_reason', 500)->nullable());
        Schema::table('odometer_readings', fn (Blueprint $table) => $table->string('rejection_reason', 500)->nullable());
    }

    public function down(): void
    {
        Schema::table('service_order_voids', fn (Blueprint $table) => $table->dropColumn('rejection_reason'));
        Schema::table('odometer_readings', fn (Blueprint $table) => $table->dropColumn('rejection_reason'));
    }
};
