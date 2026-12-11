<?php

namespace App\Enums;

/** Medidor del activo. Su valor se guarda en `vehicles.current_km`. */
enum MeterTypeEnum: string
{
    case Km = 'KM';
    case Hours = 'HOURS';
    case None = 'NONE';

    public function label(): string
    {
        return match ($this) {
            self::Km => __('Kilometers'),
            self::Hours => __('Hour meter'),
            self::None => __('No meter'),
        };
    }

    public function unit(): string
    {
        return match ($this) {
            self::Km => 'km',
            self::Hours => 'h',
            self::None => '',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $case): array => [$case->value => $case->label()])->all();
    }
}
