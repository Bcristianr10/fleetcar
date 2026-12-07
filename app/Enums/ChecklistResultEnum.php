<?php

namespace App\Enums;

enum ChecklistResultEnum: string
{
    case Ok = 'OK';
    case Failure = 'FAILURE';
    case NotApplicable = 'NOT_APPLICABLE';

    public function label(): string
    {
        return match ($this) {
            self::Ok => __('OK'),
            self::Failure => __('Failure'),
            self::NotApplicable => __('Not applicable'),
        };
    }
}
