<?php

namespace Tests\Feature;

use App\Enums\PermissionsEnum;
use App\Enums\RolesEnum;
use App\Models\User;
use App\Policies\RolePolicy;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PoliciesTest extends TestCase
{
    public function test_user_policy_requires_matching_permissions(): void
    {
        $target = User::factory()->create();
        $viewer = $this->userWithPermissions(PermissionsEnum::ViewUsers);

        $this->assertTrue($viewer->can('viewAny', User::class));
        $this->assertTrue($viewer->can('view', $target));
        $this->assertFalse($viewer->can('create', User::class));
        $this->assertFalse($viewer->can('update', $target));
        $this->assertFalse($viewer->can('delete', $target));
    }

    public function test_user_policy_grants_with_permissions(): void
    {
        $target = User::factory()->create();
        $manager = $this->userWithPermissions(PermissionsEnum::CreateUsers, PermissionsEnum::UpdateUsers, PermissionsEnum::DeleteUsers);

        $this->assertTrue($manager->can('create', User::class));
        $this->assertTrue($manager->can('update', $target));
        $this->assertTrue($manager->can('delete', $target));
    }

    public function test_nobody_can_delete_themselves(): void
    {
        $admin = $this->userWithRole(RolesEnum::Admin);

        $this->assertFalse($admin->can('delete', $admin));
    }

    public function test_non_admin_cannot_manage_admins(): void
    {
        $admin = $this->userWithRole(RolesEnum::Admin);
        $manager = $this->userWithPermissions(PermissionsEnum::UpdateUsers, PermissionsEnum::DeleteUsers);

        $this->assertFalse($manager->can('update', $admin));
        $this->assertFalse($manager->can('delete', $admin));
        $this->assertTrue($admin->can('update', $this->userWithRole(RolesEnum::Admin)));
    }

    public function test_non_admin_cannot_manage_users_with_more_permissions(): void
    {
        $manager = $this->userWithPermissions(PermissionsEnum::UpdateUsers);
        $stronger = $this->userWithPermissions(PermissionsEnum::UpdateUsers, PermissionsEnum::ManageItems);
        $weaker = $this->userWithPermissions(PermissionsEnum::UpdateUsers);

        $this->assertFalse($manager->can('update', $stronger));
        $this->assertTrue($manager->can('update', $weaker));
    }

    public function test_bulk_delete_is_never_allowed(): void
    {
        $admin = $this->userWithRole(RolesEnum::Admin);

        $this->assertFalse($admin->can('deleteAny', User::class));
        $this->assertFalse((new RolePolicy)->deleteAny($admin));
    }

    public function test_role_policy_is_admin_only(): void
    {
        $role = Role::findOrCreate('custom');
        $admin = $this->userWithRole(RolesEnum::Admin);
        $office = $this->userWithRole(RolesEnum::Office);
        $policy = new RolePolicy;

        $this->assertTrue($policy->viewAny($admin));
        $this->assertTrue($policy->create($admin));
        $this->assertTrue($policy->update($admin, $role));
        $this->assertFalse($policy->viewAny($office));
        $this->assertFalse($policy->create($office));
        $this->assertFalse($policy->update($office, $role));
    }

    public function test_system_roles_cannot_be_deleted_but_custom_ones_can(): void
    {
        $admin = $this->userWithRole(RolesEnum::Admin);
        $policy = new RolePolicy;

        $this->assertFalse($policy->delete($admin, Role::findByName(RolesEnum::Office->value)));
        $this->assertTrue($policy->delete($admin, Role::findOrCreate('custom')));
        $this->assertFalse($policy->delete($this->userWithRole(RolesEnum::Office), Role::findOrCreate('custom')));
    }
}
