<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('scan_codes', function (Blueprint $table) {
            $table->id();
            $table->enum('type', ['ITEM','BATCH','VEHICLE']);
            $table->unsignedBigInteger('reference_id');
            $table->string('code', 100);
            $table->boolean('active')->default(true);
            $table->unique(['type', 'code']);
            $table->index(['type', 'reference_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('scan_codes');
    }
};
