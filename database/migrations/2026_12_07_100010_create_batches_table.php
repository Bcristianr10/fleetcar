<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('goods_receipt_id')->constrained('goods_receipts')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('purchase_order_line_id')->constrained('purchase_order_lines')->cascadeOnUpdate()->restrictOnDelete();
            $table->decimal('received_quantity', 12, 3);
            $table->decimal('actual_unit_cost', 14, 2);
            $table->date('manufactured_on')->nullable();
            $table->date('expires_on')->nullable();
            $table->index('expires_on');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('batches');
    }
};
