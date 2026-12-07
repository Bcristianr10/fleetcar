<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stocks', function (Blueprint $table) {
            $table->foreignId('batch_id')->constrained('batches')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('workshop_id')->constrained('workshops')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnUpdate()->restrictOnDelete();
            $table->decimal('available_quantity', 12, 3);
            $table->primary(['batch_id', 'workshop_id', 'company_id']);
            $table->index(['workshop_id', 'company_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stocks');
    }
};
