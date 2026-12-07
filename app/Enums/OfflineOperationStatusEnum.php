<?php

namespace App\Enums;

enum OfflineOperationStatusEnum: string
{
    case Pending = 'PENDING';
    case Applied = 'APPLIED';
    case Conflict = 'CONFLICT';
    case Rejected = 'REJECTED';

    public function label(): string
    {
        return match ($this) {
            self::Pending => __('Pending'),
            self::Applied => __('Applied'),
            self::Conflict => __('Conflict'),
            self::Rejected => __('Rejected'),
        };
    }
}
