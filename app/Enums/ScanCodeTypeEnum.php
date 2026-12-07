<?php

namespace App\Enums;

enum ScanCodeTypeEnum: string
{
    case Item = 'ITEM';
    case Batch = 'BATCH';
    case Vehicle = 'VEHICLE';

    public function label(): string
    {
        return match ($this) {
            self::Item => __('Item'),
            self::Batch => __('Batch'),
            self::Vehicle => __('Vehicle'),
        };
    }
}
