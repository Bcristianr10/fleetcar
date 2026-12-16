<?php

namespace App\Enums;

/** Propiedad del equipo: propio o de un tercero al que se le factura el mantenimiento. */
enum OwnershipEnum: string
{
    case Internal = 'INTERNAL';
    case External = 'EXTERNAL';

    public function label(): string
    {
        return match ($this) {
            self::Internal => __('Internal'),
            self::External => __('External'),
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $case): array => [$case->value => $case->label()])->all();
    }
}
