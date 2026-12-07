<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('external_services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_request_id')->constrained('service_requests')->cascadeOnUpdate()->restrictOnDelete();
            $table->string('agency', 150);
            $table->decimal('cost', 14, 2)->nullable();
            $table->date('date');
            $table->text('details')->nullable();
            $table->unique('service_request_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('external_services');
    }
};
