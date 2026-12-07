<?php

namespace App\Enums;

enum OdometerReadingStatusEnum: string
{
    case Valid = 'VALID';
    case Suspicious = 'SUSPICIOUS';
    case Rejected = 'REJECTED';

    public function label(): string
    {
        return match ($this) {
            self::Valid => __('Valid'),
            self::Suspicious => __('Suspicious'),
            self::Rejected => __('Rejected'),
        };
    }
}
