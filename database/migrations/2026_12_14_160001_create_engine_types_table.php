<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/** El tipo de motor pasa de lista fija a catálogo. */
return new class extends Migration
{
    /** SQLite reconstruye `vehicles` al añadir la llave: fuera de transacción para no borrar en cascada. */
    public $withinTransaction = false;

    public function up(): void
    {
        Schema::create('engine_types', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 60)->unique();
            $table->boolean('active')->default(true);
        });

        Schema::withoutForeignKeyConstraints(fn () => Schema::table('vehicles', function (Blueprint $table): void {
            $table->foreignId('engine_type_id')->nullable()->constrained('engine_types')->cascadeOnUpdate()->restrictOnDelete();
        }));

        DB::table('vehicles')->whereNotNull('engine_type')->distinct()->pluck('engine_type')->each(function (string $engine): void {
            $id = DB::table('engine_types')->insertGetId(['name' => str($engine)->lower()->ucfirst()->value()]);
            DB::table('vehicles')->where('engine_type', $engine)->update(['engine_type_id' => $id]);
        });

        Schema::withoutForeignKeyConstraints(fn () => Schema::table('vehicles', fn (Blueprint $table) => $table->dropColumn('engine_type')));

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $permission = Permission::findOrCreate('manage-engine-types');
        Role::whereIn('name', ['admin', 'office'])->get()->each(fn (Role $role) => $role->givePermissionTo($permission));
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Schema::withoutForeignKeyConstraints(function (): void {
            Schema::table('vehicles', fn (Blueprint $table) => $table->string('engine_type', 20)->nullable());

            DB::table('engine_types')->get()->each(fn (object $engine) => DB::table('vehicles')->where('engine_type_id', $engine->id)->update(['engine_type' => mb_strtoupper(mb_substr($engine->name, 0, 20))]));

            Schema::table('vehicles', function (Blueprint $table): void {
                $table->dropForeign(['engine_type_id']);
                $table->dropColumn('engine_type_id');
            });
        });

        Schema::dropIfExists('engine_types');
        Permission::where('name', 'manage-engine-types')->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
