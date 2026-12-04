<?php

namespace App\Policies;

use App\Enums\RolesEnum;
use App\Models\User;
use Spatie\Permission\Models\Role;

class RolePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function view(User $user, Role $role): bool
    {
        return $user->isAdmin();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, Role $role): bool
    {
        return $user->isAdmin();
    }

    /**
     * Los roles base del sistema no se pueden borrar.
     */
    public function delete(User $user, Role $role): bool
    {
        return $user->isAdmin() && ! RolesEnum::tryFrom($role->name);
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
