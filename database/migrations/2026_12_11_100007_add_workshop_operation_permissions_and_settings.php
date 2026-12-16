<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    /** Permisos nuevos y los roles que los reciben (el administrador, todos). */
    private const array PERMISSIONS = [
        'view-maintenance-calendar' => ['office', 'approver', 'mechanic'],
        'manage-maintenance-plans' => ['office'],
        'view-asset-loans' => ['office', 'approver'],
        'manage-asset-loans' => ['office'],
        'approve-warranty-work' => ['approver'],
        'register-past-services' => ['office'],
        'view-finance-report' => ['office', 'approver'],
        'view-inventory-analytics' => ['office', 'approver'],
        'request-emergency-purchases' => ['mechanic'],
    ];

    public function up(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (self::PERMISSIONS as $name => $roles) {
            $permission = Permission::findOrCreate($name);
            Role::whereIn('name', ['admin', ...$roles])->get()->each(fn (Role $role) => $role->givePermissionTo($permission));
        }

        DB::table('system_settings')->insertOrIgnore([
            'key' => 'signature_required',
            'value' => '0',
            'description' => 'Require the delivery signature to close a service order',
        ]);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Permission::whereIn('name', array_keys(self::PERMISSIONS))->delete();
        DB::table('system_settings')->where('key', 'signature_required')->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
