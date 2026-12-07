<?php

namespace App\Enums;

enum CheckStageEnum: string
{
    case CheckIn = 'CHECK_IN';
    case CheckOut = 'CHECK_OUT';

    public function label(): string
    {
        return match ($this) {
            self::CheckIn => __('Check-in'),
            self::CheckOut => __('Check-out'),
        };
    }
}
