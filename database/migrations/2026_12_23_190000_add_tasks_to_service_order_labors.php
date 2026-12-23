<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('service_order_labors', function (Blueprint $table) {
            $table->string('status', 20)->default('PENDING');
            $table->dateTime('completed_at')->nullable();
            $table->foreignId('completed_by_id')->nullable()->constrained('users')->cascadeOnUpdate()->nullOnDelete();
            $table->foreignId('added_by_id')->nullable()->constrained('users')->cascadeOnUpdate()->nullOnDelete();
            $table->boolean('added_during_progress')->default(false);
        });

        Schema::create('service_order_task_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_order_labor_id')->constrained('service_order_labors')->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnUpdate()->restrictOnDelete();
            $table->dateTime('started_at');
            $table->dateTime('ended_at')->nullable();
            $table->string('pause_reason', 500)->nullable();
            $table->string('end_kind', 20)->nullable();
            $table->index(['service_order_labor_id', 'ended_at']);
        });

        // Lo ya terminado o anulado no se vuelve a marcar.
        DB::table('service_order_labors')->whereIn('service_order_id', DB::table('service_orders')->whereIn('status', ['CLOSED', 'VOIDED'])->select('id'))->update(['status' => 'DONE']);
    }

    public function down(): void
    {
        Schema::dropIfExists('service_order_task_sessions');
        Schema::table('service_order_labors', function (Blueprint $table) {
            $table->dropConstrainedForeignId('completed_by_id');
            $table->dropConstrainedForeignId('added_by_id');
            $table->dropColumn(['status', 'completed_at', 'added_during_progress']);
        });
    }
};
