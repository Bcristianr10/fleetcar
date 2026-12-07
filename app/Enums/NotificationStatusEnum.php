<?php

namespace App\Enums;

enum NotificationStatusEnum: string
{
    case Pending = 'PENDING';
    case Sent = 'SENT';
    case Failed = 'FAILED';
    case Read = 'READ';

    public function label(): string
    {
        return match ($this) {
            self::Pending => __('Pending'),
            self::Sent => __('Sent'),
            self::Failed => __('Failed'),
            self::Read => __('Read'),
        };
    }
}
