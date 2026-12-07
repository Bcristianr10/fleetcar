<?php

namespace App\Enums;

enum ItemTypeEnum: string
{
    case Supply = 'SUPPLY';
    case Part = 'PART';

    public function label(): string
    {
        return match ($this) {
            self::Supply => __('Supply'),
            self::Part => __('Part'),
        };
    }
}
