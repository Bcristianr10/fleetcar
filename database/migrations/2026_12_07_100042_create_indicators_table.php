<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('indicators', function (Blueprint $table) {
            $table->id();
            $table->foreignId('alert_type_id')->nullable()->constrained('alert_types')->cascadeOnUpdate()->restrictOnDelete();
            $table->string('code', 40);
            $table->string('name', 120);
            $table->string('unit', 20);
            $table->decimal('threshold', 14, 2)->nullable();
            $table->unique('code');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('indicators');
    }
};
