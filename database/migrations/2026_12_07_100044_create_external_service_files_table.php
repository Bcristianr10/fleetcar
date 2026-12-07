<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('external_service_files', function (Blueprint $table) {
            $table->id();
            $table->foreignId('external_service_id')->constrained('external_services')->cascadeOnUpdate()->cascadeOnDelete();
            $table->string('name', 150);
            $table->string('file_url', 500);
            $table->dateTime('date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('external_service_files');
    }
};
