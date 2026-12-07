<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('offline_operations', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid');
            $table->foreignId('user_id')->constrained('users')->cascadeOnUpdate()->restrictOnDelete();
            $table->string('type', 40);
            $table->json('payload');
            $table->dateTime('device_date');
            $table->dateTime('synced_at')->nullable();
            $table->enum('status', ['PENDING','APPLIED','CONFLICT','REJECTED']);
            $table->string('details', 500)->nullable();
            $table->unique('uuid');
            $table->index(['status', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('offline_operations');
    }
};
