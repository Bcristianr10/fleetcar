<?php

namespace App\Enums;

/** Dónde se atiende la orden. */
enum ServiceSiteEnum: string
{
    case Workshop = 'WORKSHOP';
    case Road = 'ROAD';

    public function label(): string
    {
        return match ($this) {
            self::Workshop => __('Workshop'),
            self::Road => __('Roadside rescue'),
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $case): array => [$case->value => $case->label()])->all();
    }
}
