<?php

namespace App\Enums;

/** Estado de un equipo prestado, al salir y al regresar. */
enum LoanConditionEnum: string
{
    case Good = 'GOOD';
    case Fair = 'FAIR';
    case Damaged = 'DAMAGED';

    public function label(): string
    {
        return match ($this) {
            self::Good => __('Good'),
            self::Fair => __('Fair, with wear'),
            self::Damaged => __('Damaged'),
        };
    }

    /** Los casos van de mejor a peor estado. */
    public function isWorseThan(self $other): bool
    {
        return array_search($this, self::cases(), true) > array_search($other, self::cases(), true);
    }

    public function color(): string
    {
        return match ($this) {
            self::Good => 'success',
            self::Fair => 'warning',
            self::Damaged => 'danger',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $case): array => [$case->value => $case->label()])->all();
    }
}
