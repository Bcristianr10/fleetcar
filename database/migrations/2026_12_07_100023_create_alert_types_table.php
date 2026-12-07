<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('alert_types', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40);
            $table->string('name', 120);
            $table->foreignId('target_role_id')->constrained('roles')->cascadeOnUpdate()->restrictOnDelete();
            $table->unsignedInteger('lead_days');
            $table->boolean('active')->default(true);
            $table->unique('code');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('alert_types');
    }
};
