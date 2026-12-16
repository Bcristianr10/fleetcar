<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Un plan puede ser de un equipo o de una categoría. El de categoría es la plantilla: de ella
     * nace un plan por equipo (template_id), que sigue su intervalo salvo que se excluya.
     */
    public function up(): void
    {
        Schema::table('maintenance_plans', function (Blueprint $table) {
            $table->foreignId('vehicle_id')->nullable()->change();
            $table->string('category', 20)->nullable();
            $table->foreignId('template_id')->nullable()->constrained('maintenance_plans')->cascadeOnUpdate()->cascadeOnDelete();
            $table->boolean('is_excluded')->default(false);
            $table->unique(['category', 'job_type_id']);
        });
    }

    public function down(): void
    {
        Schema::table('maintenance_plans', function (Blueprint $table) {
            $table->dropUnique(['category', 'job_type_id']);
            $table->dropConstrainedForeignId('template_id');
            $table->dropColumn(['category', 'is_excluded']);
        });
    }
};
