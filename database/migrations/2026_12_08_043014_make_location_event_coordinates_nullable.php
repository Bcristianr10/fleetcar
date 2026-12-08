<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Sin GPS el evento se guarda igual, como no validado. */
    public function up(): void
    {
        Schema::table('service_order_location_events', function (Blueprint $table) {
            $table->decimal('latitude', 9, 6)->nullable()->change();
            $table->decimal('longitude', 9, 6)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('service_order_location_events', function (Blueprint $table) {
            $table->decimal('latitude', 9, 6)->nullable(false)->change();
            $table->decimal('longitude', 9, 6)->nullable(false)->change();
        });
    }
};
