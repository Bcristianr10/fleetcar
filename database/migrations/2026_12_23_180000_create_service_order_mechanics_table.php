<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('service_order_mechanics', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_order_id')->constrained('service_orders')->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('assigned_by_id')->nullable()->constrained('users')->cascadeOnUpdate()->nullOnDelete();
            $table->dateTime('assigned_at');
            $table->unique(['service_order_id', 'user_id']);
        });

        // El mecánico de cada orden existente queda como asignado.
        DB::table('service_orders')->join('service_requests', 'service_requests.id', '=', 'service_orders.service_request_id')
            ->select(['service_orders.id as order_id', 'service_requests.mechanic_id'])->get()
            ->each(fn (object $row) => DB::table('service_order_mechanics')->insert(['service_order_id' => $row->order_id, 'user_id' => $row->mechanic_id, 'assigned_at' => now()]));
    }

    public function down(): void
    {
        Schema::dropIfExists('service_order_mechanics');
    }
};
