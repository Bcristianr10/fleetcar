<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('item_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 60)->unique();
            $table->decimal('margin_percent', 6, 2)->nullable();
            $table->boolean('active')->default(true);
        });

        Schema::table('items', function (Blueprint $table) {
            $table->foreignId('item_category_id')->nullable()->constrained()->cascadeOnUpdate()->nullOnDelete();
            $table->decimal('margin_percent', 6, 2)->nullable();
        });

        // Se guarda el porcentaje vigente al usar el repuesto: cambiarlo no altera órdenes anteriores.
        Schema::table('material_issue_lines', fn (Blueprint $table) => $table->decimal('margin_percent', 6, 2)->default(0));

        DB::table('system_settings')->insertOrIgnore([
            'key' => 'parts_margin_percent',
            'value' => '0',
            'description' => 'Profit percentage added to parts billed to external equipment',
        ]);
    }

    public function down(): void
    {
        DB::table('system_settings')->where('key', 'parts_margin_percent')->delete();
        Schema::table('material_issue_lines', fn (Blueprint $table) => $table->dropColumn('margin_percent'));
        Schema::table('items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('item_category_id');
            $table->dropColumn('margin_percent');
        });
        Schema::dropIfExists('item_categories');
    }
};
