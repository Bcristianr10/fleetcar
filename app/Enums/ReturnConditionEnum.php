<?php

namespace App\Enums;

enum ReturnConditionEnum: string
{
    case Good = 'GOOD';
    case Damaged = 'DAMAGED';

    public function label(): string
    {
        return match ($this) {
            self::Good => __('Good condition'),
            self::Damaged => __('Damaged'),
        };
    }
}
