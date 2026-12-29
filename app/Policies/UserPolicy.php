<?php

namespace App\Policies;

use App\Enums\PermissionsEnum;
use App\Models\User;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(PermissionsEnum::ViewUsers->value);
    }

    public function view(User $user, User $model): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->can(PermissionsEnum::CreateUsers->value);
    }

    public function update(User $user, User $model): bool
    {
        return $user->can(PermissionsEnum::UpdateUsers->value) && $this->canManage($user, $model);
    }

    public function delete(User $user, User $model): bool
    {
        return ! $user->is($model)
            && $user->can(PermissionsEnum::DeleteUsers->value)
            && $this->canManage($user, $model);
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }

    /**
     * Solo un administrador modifica a otro administrador; los demás, solo a quien no tenga más permisos que ellos.
     */
    private function canManage(User $user, User $model): bool
    {
        return $user->isAdmin() || (! $model->isAdmin()
            && $model->getAllPermissions()->pluck('name')->diff($user->getAllPermissions()->pluck('name'))->isEmpty());
    }
}
