<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notification_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('template_id')->constrained('notification_templates')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('alert_id')->nullable()->constrained('alerts')->cascadeOnUpdate()->restrictOnDelete();
            $table->enum('channel', ['EMAIL','WHATSAPP','PUSH']);
            $table->enum('status', ['PENDING','SENT','FAILED','READ']);
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->dateTime('sent_at')->nullable();
            $table->dateTime('read_at')->nullable();
            $table->index(['status', 'channel']);
            $table->index(['user_id', 'read_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_messages');
    }
};
