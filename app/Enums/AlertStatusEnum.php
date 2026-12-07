<?php

namespace App\Enums;

enum AlertStatusEnum: string
{
    case Scheduled = 'SCHEDULED';
    case Triggered = 'TRIGGERED';
    case Handled = 'HANDLED';
    case Cancelled = 'CANCELLED';

    public function label(): string
    {
        return match ($this) {
            self::Scheduled => __('Scheduled'),
            self::Triggered => __('Triggered'),
            self::Handled => __('Handled'),
            self::Cancelled => __('Cancelled'),
        };
    }
}
