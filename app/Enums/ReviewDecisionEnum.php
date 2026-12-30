<?php

namespace App\Enums;

enum ReviewDecisionEnum: string
{
    case Approved = 'APPROVED';
    case Returned = 'RETURNED';

    public function label(): string
    {
        return match ($this) {
            self::Approved => __('Approved'),
            self::Returned => __('Returned for rework'),
        };
    }
}
