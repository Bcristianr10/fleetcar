<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('items', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->enum('type', ['SUPPLY','PART']);
            $table->string('unit', 20);
            $table->unsignedInteger('lifespan_km')->nullable();
            $table->unsignedInteger('lifespan_days')->nullable();
            $table->unsignedInteger('warning_km')->nullable();
            $table->unsignedInteger('warning_days')->nullable();
            $table->index('type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('items');
    }
};
