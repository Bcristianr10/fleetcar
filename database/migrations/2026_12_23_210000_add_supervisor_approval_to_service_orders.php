<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    /** Permisos nuevos y los roles que los reciben (el administrador, todos). */
    private const array PERMISSIONS = [
        'approve-service-orders' => ['approver'],
        'edit-service-order-items' => ['approver'],
    ];

    public function up(): void
    {
        Schema::table('service_orders', function (Blueprint $table) {
            $table->dateTime('submitted_at')->nullable();
            $table->foreignId('submitted_by_id')->nullable()->constrained('users')->cascadeOnUpdate()->nullOnDelete();
            $table->dateTime('approved_at')->nullable();
            $table->foreignId('approved_by_id')->nullable()->constrained('users')->cascadeOnUpdate()->nullOnDelete();
        });

        Schema::create('service_order_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_order_id')->constrained('service_orders')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnUpdate()->restrictOnDelete();
            $table->string('decision', 20);
            $table->string('notes', 500)->nullable();
            $table->dateTime('created_at');
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (self::PERMISSIONS as $name => $roles) {
            $permission = Permission::findOrCreate($name);
            Role::whereIn('name', ['admin', ...$roles])->get()->each(fn (Role $role) => $role->givePermissionTo($permission));
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Permission::whereIn('name', array_keys(self::PERMISSIONS))->delete();
        Schema::dropIfExists('service_order_reviews');
        Schema::table('service_orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('submitted_by_id');
            $table->dropConstrainedForeignId('approved_by_id');
            $table->dropColumn(['submitted_at', 'approved_at']);
        });
    }
};
