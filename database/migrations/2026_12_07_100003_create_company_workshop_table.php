<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('company_workshop', function (Blueprint $table) {
            $table->foreignId('company_id')->constrained('companies')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('workshop_id')->constrained('workshops')->cascadeOnUpdate()->restrictOnDelete();
            $table->primary(['company_id', 'workshop_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('company_workshop');
    }
};
