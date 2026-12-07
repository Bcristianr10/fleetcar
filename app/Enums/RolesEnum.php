<?php

namespace App\Enums;

enum RolesEnum: string
{
    case Admin = 'admin';
    case Office = 'office';
    case Approver = 'approver';
    case Mechanic = 'mechanic';
    case User = 'user';

    public function label(): string
    {
        return match ($this) {
            self::Admin => __('Administrator'),
            self::Office => __('Office staff'),
            self::Approver => __('Approver'),
            self::Mechanic => __('Mechanic'),
            self::User => __('User'),
        };
    }
}
