<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        // `unit` pasa a ser la unidad de inventario; la de compra y su factor se definen aparte.
        Schema::table('items', function (Blueprint $table) {
            $table->string('purchase_unit', 20)->nullable();
            $table->decimal('conversion_factor', 12, 3)->default(1);
        });

        // La línea guarda su propio factor: cambiar el del producto no altera compras anteriores.
        Schema::table('purchase_order_lines', function (Blueprint $table) {
            $table->string('purchase_unit', 20)->nullable();
            $table->decimal('conversion_factor', 12, 3)->default(1);
            $table->decimal('estimated_cost', 14, 4)->nullable()->change();
        });

        Schema::table('batches', fn (Blueprint $table) => $table->decimal('actual_unit_cost', 14, 4)->change());
        Schema::table('material_issue_lines', fn (Blueprint $table) => $table->decimal('unit_cost', 14, 4)->change());

        // El supervisor también mantiene el catálogo (y crea productos desde la compra).
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Role::where('name', 'approver')->first()?->givePermissionTo(Permission::findOrCreate('manage-items'));
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Schema::table('purchase_order_lines', fn (Blueprint $table) => $table->dropColumn(['purchase_unit', 'conversion_factor']));
        Schema::table('items', fn (Blueprint $table) => $table->dropColumn(['purchase_unit', 'conversion_factor']));
    }
};
