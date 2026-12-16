<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vehicles', function (Blueprint $table) {
            $table->string('category', 20)->nullable()->index();
            $table->string('meter_type', 10)->default('KM');
            $table->string('description', 150)->nullable();
        });

        Schema::table('users', fn (Blueprint $table) => $table->decimal('hourly_cost', 14, 2)->nullable());
        Schema::table('items', fn (Blueprint $table) => $table->boolean('is_high_rotation')->default(false));
    }

    public function down(): void
    {
        Schema::table('vehicles', function (Blueprint $table) {
            $table->dropIndex(['category']);
            $table->dropColumn(['category', 'meter_type', 'description']);
        });
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('hourly_cost'));
        Schema::table('items', fn (Blueprint $table) => $table->dropColumn('is_high_rotation'));
    }
};
