<?php

namespace App\Enums;

enum PurchaseOrderStatusEnum: string
{
    case PendingApproval = 'PENDING_APPROVAL';
    case Rejected = 'REJECTED';
    case Approved = 'APPROVED';
    case Partial = 'PARTIAL';
    case Closed = 'CLOSED';
    case Cancelled = 'CANCELLED';

    public function label(): string
    {
        return match ($this) {
            self::PendingApproval => __('Pending approval'),
            self::Rejected => __('Rejected'),
            self::Approved => __('Approved'),
            self::Partial => __('Partial'),
            self::Closed => __('Closed'),
            self::Cancelled => __('Cancelled'),
        };
    }
}
