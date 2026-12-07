<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('workshops', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->boolean('active')->default(true);
            $table->decimal('latitude', 9, 6)->nullable();
            $table->decimal('longitude', 9, 6)->nullable();
            $table->unsignedInteger('radius_meters');
            $table->unsignedInteger('tolerance_meters');
            $table->boolean('requires_location');
            $table->index('active');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('workshops');
    }
};
