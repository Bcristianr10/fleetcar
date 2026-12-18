<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vehicles', function (Blueprint $table): void {
            // Generador montado sobre un chasis; cada chasis lleva un solo generador.
            $table->foreignId('mounted_on_id')->nullable()->unique()->constrained('vehicles')->cascadeOnUpdate()->nullOnDelete();
        });

        Schema::table('service_requests', function (Blueprint $table): void {
            // Se amplía el tipo con ATTACH y DETACH.
            $table->string('type', 15)->change();
            $table->foreignId('linked_vehicle_id')->nullable()->constrained('vehicles')->cascadeOnUpdate()->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('service_requests', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('linked_vehicle_id');
        });

        Schema::table('vehicles', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('mounted_on_id');
        });
    }
};
