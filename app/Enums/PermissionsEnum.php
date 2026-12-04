<?php

namespace App\Enums;

enum PermissionsEnum: string
{
    case AccessAdminPanel = 'access-admin-panel';
    case ViewUsers = 'view-users';
    case CreateUsers = 'create-users';
    case UpdateUsers = 'update-users';
    case DeleteUsers = 'delete-users';

    public function label(): string
    {
        return match ($this) {
            self::AccessAdminPanel => __('Access admin panel'),
            self::ViewUsers => __('View users'),
            self::CreateUsers => __('Create users'),
            self::UpdateUsers => __('Edit users'),
            self::DeleteUsers => __('Delete users'),
        };
    }
}
