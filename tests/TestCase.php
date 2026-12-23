<?php

namespace Tests;

use App\Enums\PermissionsEnum;
use App\Enums\RolesEnum;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
    }

    /**
     * Crea un usuario activo con el rol indicado.
     *
     * @param  array<string, mixed>  $attributes
     */
    protected function userWithRole(RolesEnum $role, array $attributes = []): User
    {
        return tap(User::factory()->create(['active' => true, 'must_change_password' => false, ...$attributes]))
            ->assignRole($role->value);
    }

    /**
     * Crea un usuario activo con permisos directos, sin rol.
     */
    protected function userWithPermissions(PermissionsEnum ...$permissions): User
    {
        return tap(User::factory()->create(['active' => true, 'must_change_password' => false]))
            ->givePermissionTo(array_map(fn (PermissionsEnum $permission) => $permission->value, $permissions));
    }

    /**
     * Autentica una petición con un usuario del rol indicado.
     */
    protected function actingAsRole(RolesEnum $role): static
    {
        return $this->actingAs($this->userWithRole($role));
    }
}
