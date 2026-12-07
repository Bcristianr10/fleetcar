<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('service_order_checklist_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_order_checklist_id')->constrained('service_order_checklists', indexName: 'soca_service_order_checklist_id_foreign')->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignId('item_id')->constrained('checklist_template_items')->cascadeOnUpdate()->restrictOnDelete();
            $table->enum('result', ['OK','FAILURE','NOT_APPLICABLE']);
            $table->string('note', 500)->nullable();
            $table->unique(['service_order_checklist_id', 'item_id'], 'soca_service_order_checklist_id_item_id_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_order_checklist_answers');
    }
};
