<?php

namespace App\Enums;

enum LocationResultEnum: string
{
    case Inside = 'INSIDE';
    case Tolerance = 'TOLERANCE';
    case Outside = 'OUTSIDE';
    case NotValidated = 'NOT_VALIDATED';

    public function label(): string
    {
        return match ($this) {
            self::Inside => __('Inside'),
            self::Tolerance => __('Within tolerance'),
            self::Outside => __('Outside'),
            self::NotValidated => __('Not validated'),
        };
    }
}
