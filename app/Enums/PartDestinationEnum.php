<?php

namespace App\Enums;

/** Destino de una pieza comprada, para Finanzas. */
enum PartDestinationEnum: string
{
    case Vehicle = 'VEHICLE';
    case Stock = 'STOCK';

    public function label(): string
    {
        return match ($this) {
            self::Vehicle => __('For a vehicle'),
            self::Stock => __('Contingency / Stock'),
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $case): array => [$case->value => $case->label()])->all();
    }
}
