<?php

namespace App\Enums;

enum RolesEnum: string
{
    case Admin = 'admin';
    case User = 'user';

    public function label(): string
    {
        return match ($this) {
            self::Admin => __('Administrator'),
            self::User => __('User'),
        };
    }
}
