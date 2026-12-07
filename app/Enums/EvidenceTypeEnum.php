<?php

namespace App\Enums;

enum EvidenceTypeEnum: string
{
    case Before = 'BEFORE';
    case After = 'AFTER';
    case RemovedPart = 'REMOVED_PART';
    case Odometer = 'ODOMETER';
    case Other = 'OTHER';

    public function label(): string
    {
        return match ($this) {
            self::Before => __('Before'),
            self::After => __('After'),
            self::RemovedPart => __('Removed part'),
            self::Odometer => __('Odometer'),
            self::Other => __('Other'),
        };
    }
}
