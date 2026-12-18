<?php

namespace App\Enums;

enum ServiceRequestTypeEnum: string
{
    case Preventive = 'PREVENTIVE';
    case Corrective = 'CORRECTIVE';
    case Attach = 'ATTACH';
    case Detach = 'DETACH';

    public function label(): string
    {
        return match ($this) {
            self::Preventive => __('Preventive'),
            self::Corrective => __('Corrective'),
            self::Attach => __('Associate chassis and generator'),
            self::Detach => __('Separate chassis and generator'),
        };
    }

    /** Las órdenes de asociar o separar no llevan trabajos del catálogo. */
    public function isLink(): bool
    {
        return in_array($this, [self::Attach, self::Detach], true);
    }
}
