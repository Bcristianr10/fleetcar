<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('alerts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('alert_type_id')->constrained('alert_types')->cascadeOnUpdate()->restrictOnDelete();
            $table->string('entity', 40);
            $table->unsignedBigInteger('entity_id');
            $table->string('message', 500);
            $table->date('due_on')->nullable();
            $table->date('notify_on')->nullable();
            $table->enum('status', ['SCHEDULED','TRIGGERED','HANDLED','CANCELLED']);
            $table->dateTime('created_on');
            $table->dateTime('triggered_at')->nullable();
            $table->dateTime('handled_at')->nullable();
            $table->foreignId('handled_by')->nullable()->constrained('users')->cascadeOnUpdate()->restrictOnDelete();
            $table->index(['status', 'notify_on']);
            $table->index(['entity', 'entity_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('alerts');
    }
};
