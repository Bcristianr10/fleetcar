<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->cascadeOnUpdate()->restrictOnDelete();
            $table->string('entity', 40);
            $table->unsignedBigInteger('entity_id');
            $table->enum('action', ['CREATE','UPDATE','VOID','APPROVE','REJECT','OTHER']);
            $table->json('old_value')->nullable();
            $table->json('new_value')->nullable();
            $table->string('ip', 45)->nullable();
            $table->string('device', 200)->nullable();
            $table->dateTime('date');
            $table->index(['entity', 'entity_id']);
            $table->index(['user_id', 'date']);
            $table->index('date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
    }
};
