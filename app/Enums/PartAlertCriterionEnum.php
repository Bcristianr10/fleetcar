<?php

namespace App\Enums;

enum PartAlertCriterionEnum: string
{
    case Mileage = 'MILEAGE';
    case Days = 'DAYS';
    case Both = 'BOTH';

    public function label(): string
    {
        return match ($this) {
            self::Mileage => __('Mileage'),
            self::Days => __('Days'),
            self::Both => __('Both'),
        };
    }
}
