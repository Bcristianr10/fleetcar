<?php

namespace App\Enums;

enum VoidStatusEnum: string
{
    case Requested = 'REQUESTED';
    case Authorized = 'AUTHORIZED';
    case Rejected = 'REJECTED';

    public function label(): string
    {
        return match ($this) {
            self::Requested => __('Requested'),
            self::Authorized => __('Authorized'),
            self::Rejected => __('Rejected'),
        };
    }
}
