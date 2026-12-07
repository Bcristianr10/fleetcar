<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notification_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('alert_type_id')->nullable()->constrained('alert_types')->cascadeOnUpdate()->restrictOnDelete();
            $table->enum('channel', ['EMAIL','WHATSAPP','PUSH']);
            $table->string('subject', 150)->nullable();
            $table->text('body');
            $table->unique(['alert_type_id', 'channel']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_templates');
    }
};
