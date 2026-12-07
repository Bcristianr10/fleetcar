<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('job_types', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->decimal('flat_rate', 14, 2);
            $table->unsignedInteger('estimated_duration_minutes')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('job_types');
    }
};
