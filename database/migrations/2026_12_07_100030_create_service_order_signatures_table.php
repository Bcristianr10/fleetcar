<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('service_order_signatures', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_order_id')->constrained('service_orders')->cascadeOnUpdate()->restrictOnDelete();
            $table->enum('stage', ['CHECK_IN','CHECK_OUT']);
            $table->string('signer_name', 150);
            $table->string('signer_document', 30);
            $table->string('signature_url', 500);
            $table->dateTime('date');
            $table->unique(['service_order_id', 'stage']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_order_signatures');
    }
};
