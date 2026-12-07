<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('system_settings', function (Blueprint $table) {
            $table->string('key', 60);
            $table->string('value', 200);
            $table->string('description', 300);
            $table->primary('key');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('system_settings');
    }
};
