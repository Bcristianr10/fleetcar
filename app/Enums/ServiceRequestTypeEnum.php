<?php

namespace App\Enums;

enum ServiceRequestTypeEnum: string
{
    case Preventive = 'PREVENTIVE';
    case Corrective = 'CORRECTIVE';

    public function label(): string
    {
        return match ($this) {
            self::Preventive => __('Preventive'),
            self::Corrective => __('Corrective'),
        };
    }
}
