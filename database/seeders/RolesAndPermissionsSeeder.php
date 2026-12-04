<?php

namespace Database\Seeders;

use App\Enums\PermissionsEnum;
use App\Enums\RolesEnum;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = array_map(
            fn (PermissionsEnum $permission) => Permission::findOrCreate($permission->value),
            PermissionsEnum::cases(),
        );

        Role::findOrCreate(RolesEnum::Admin->value)->syncPermissions($permissions);
        Role::findOrCreate(RolesEnum::User->value);
    }
}
