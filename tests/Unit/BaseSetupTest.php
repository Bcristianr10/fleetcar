<?php

namespace Tests\Unit;

use App\Enums\PermissionsEnum;
use App\Enums\RolesEnum;
use Tests\TestCase;

class BaseSetupTest extends TestCase
{
    public function test_seeds_all_roles_and_permissions(): void
    {
        foreach (RolesEnum::cases() as $role) {
            $this->assertDatabaseHas('roles', ['name' => $role->value]);
        }

        $this->assertDatabaseCount('permissions', count(PermissionsEnum::cases()));
    }

    public function test_helper_assigns_role_and_admin_has_every_permission(): void
    {
        $admin = $this->userWithRole(RolesEnum::Admin);

        $this->assertTrue($admin->hasRole(RolesEnum::Admin->value));

        foreach (PermissionsEnum::cases() as $permission) {
            $this->assertTrue($admin->can($permission->value));
        }
    }

    public function test_helper_grants_direct_permissions_only(): void
    {
        $user = $this->userWithPermissions(PermissionsEnum::ViewInventory);

        $this->assertTrue($user->can(PermissionsEnum::ViewInventory->value));
        $this->assertFalse($user->can(PermissionsEnum::ManageItems->value));
    }
}
