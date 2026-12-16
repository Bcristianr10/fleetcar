<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    /** SQLite reconstruye `asset_loans` al añadir la llave: fuera de transacción para no borrar en cascada. */
    public $withinTransaction = false;

    public function up(): void
    {
        Schema::create('loan_types', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 60)->unique();
            $table->boolean('active')->default(true);
        });

        // Los préstamos anteriores quedan sin tipo.
        Schema::withoutForeignKeyConstraints(fn () => Schema::table('asset_loans', function (Blueprint $table): void {
            $table->foreignId('loan_type_id')->nullable()->constrained('loan_types')->cascadeOnUpdate()->restrictOnDelete();
        }));

        DB::table('loan_types')->insertOrIgnore(array_map(fn (string $name): array => ['name' => $name, 'active' => true], ['Préstamo temporal', 'Alquiler', 'Traslado entre empresas', 'Demostración']));

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $permission = Permission::findOrCreate('manage-loan-types');
        Role::whereIn('name', ['admin', 'office'])->get()->each(fn (Role $role) => $role->givePermissionTo($permission));
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Schema::withoutForeignKeyConstraints(fn () => Schema::table('asset_loans', function (Blueprint $table): void {
            $table->dropForeign(['loan_type_id']);
            $table->dropColumn('loan_type_id');
        }));

        Schema::dropIfExists('loan_types');
        Permission::where('name', 'manage-loan-types')->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
