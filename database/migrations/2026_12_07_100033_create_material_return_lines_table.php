<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('material_return_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('material_return_id')->constrained('material_returns')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('material_issue_line_id')->constrained('material_issue_lines')->cascadeOnUpdate()->restrictOnDelete();
            $table->decimal('quantity', 12, 3);
            $table->enum('status', ['GOOD','DAMAGED']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('material_return_lines');
    }
};
