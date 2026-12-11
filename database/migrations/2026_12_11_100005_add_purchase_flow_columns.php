<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('suppliers', fn (Blueprint $table) => $table->string('payment_terms', 10)->default('CASH'));

        Schema::table('purchase_orders', function (Blueprint $table) {
            $table->string('receipt_flow', 10)->default('BULK');
            $table->string('payment_terms', 10)->default('CASH');
            $table->boolean('is_emergency')->default(false);
            $table->foreignId('service_order_id')->nullable()->constrained('service_orders')->cascadeOnUpdate()->nullOnDelete();
        });

        Schema::table('purchase_order_lines', function (Blueprint $table) {
            $table->string('destination', 10)->nullable();
            $table->foreignId('vehicle_id')->nullable()->constrained('vehicles')->cascadeOnUpdate()->restrictOnDelete();
        });

        Schema::table('goods_receipts', function (Blueprint $table) {
            $table->string('reference', 100)->nullable();
            $table->date('invoice_date')->nullable();
            $table->string('file_url', 500)->nullable();
            $table->string('disk', 40)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('suppliers', fn (Blueprint $table) => $table->dropColumn('payment_terms'));
        Schema::table('purchase_orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('service_order_id');
            $table->dropColumn(['receipt_flow', 'payment_terms', 'is_emergency']);
        });
        Schema::table('purchase_order_lines', function (Blueprint $table) {
            $table->dropConstrainedForeignId('vehicle_id');
            $table->dropColumn('destination');
        });
        Schema::table('goods_receipts', fn (Blueprint $table) => $table->dropColumn(['reference', 'invoice_date', 'file_url', 'disk']));
    }
};
