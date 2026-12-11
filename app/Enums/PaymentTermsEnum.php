<?php

namespace App\Enums;

/** Condición de pago de un proveedor o una compra. */
enum PaymentTermsEnum: string
{
    case Cash = 'CASH';
    case Credit = 'CREDIT';

    public function label(): string
    {
        return match ($this) {
            self::Cash => __('Cash'),
            self::Credit => __('Credit (month-end cut-off)'),
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $case): array => [$case->value => $case->label()])->all();
    }
}
