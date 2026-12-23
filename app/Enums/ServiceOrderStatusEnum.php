<?php

namespace App\Enums;

enum ServiceOrderStatusEnum: string
{
    case Open = 'OPEN';
    case InProgress = 'IN_PROGRESS';
    case Paused = 'PAUSED';
    case PendingApproval = 'PENDING_APPROVAL';
    case Closed = 'CLOSED';
    case Voided = 'VOIDED';

    public function label(): string
    {
        return match ($this) {
            self::Open => __('Open'),
            self::InProgress => __('In progress'),
            self::Paused => __('Paused'),
            self::PendingApproval => __('Pending approval'),
            self::Closed => __('Closed'),
            self::Voided => __('Voided'),
        };
    }
}
