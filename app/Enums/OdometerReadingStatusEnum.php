<?php

namespace App\Enums;

enum OdometerReadingStatusEnum: string
{
    case Valid = 'VALID';
    case Warning = 'WARNING';

    public function label(): string
    {
        return match ($this) {
            self::Valid => __('Valid'),
            self::Warning => __('Unusual'),
        };
    }
}
