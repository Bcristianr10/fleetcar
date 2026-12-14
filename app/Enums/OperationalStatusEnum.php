<?php

namespace App\Enums;

/** Estado del equipo; "en taller" no se guarda: sale de tener una orden abierta. */
enum OperationalStatusEnum: string
{
    case Operative = 'OPERATIVE';
    case Inoperative = 'INOPERATIVE';

    public function label(): string
    {
        return match ($this) {
            self::Operative => __('Operative'),
            self::Inoperative => __('Inoperative'),
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $case): array => [$case->value => $case->label()])->all();
    }
}
