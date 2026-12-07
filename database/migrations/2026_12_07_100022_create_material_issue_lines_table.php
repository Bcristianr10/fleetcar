<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('material_issue_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('material_issue_id')->constrained('material_issues')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('batch_id')->constrained('batches')->cascadeOnUpdate()->restrictOnDelete();
            $table->decimal('quantity', 12, 3);
            $table->decimal('unit_cost', 14, 2);
            $table->string('position', 60)->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('material_issue_lines');
    }
};
