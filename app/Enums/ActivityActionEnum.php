<?php

namespace App\Enums;

enum ActivityActionEnum: string
{
    case Create = 'CREATE';
    case Update = 'UPDATE';
    case Void = 'VOID';
    case Approve = 'APPROVE';
    case Reject = 'REJECT';
    case Other = 'OTHER';

    public function label(): string
    {
        return match ($this) {
            self::Create => __('Create'),
            self::Update => __('Update'),
            self::Void => __('Void'),
            self::Approve => __('Approve'),
            self::Reject => __('Reject'),
            self::Other => __('Other'),
        };
    }
}
