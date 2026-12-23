<?php

namespace App\Enums;

enum LoanPhotoStageEnum: string
{
    case Departure = 'DEPARTURE';
    case Return = 'RETURN';

    public function label(): string
    {
        return match ($this) {
            self::Departure => __('Departure'),
            self::Return => __('Return'),
        };
    }
}
