<?php

namespace App\Enums;

/** Motor de los cabezales. */
enum EngineTypeEnum: string
{
    case International = 'INTERNATIONAL';
    case Freelander = 'FREELANDER';
    case Other = 'OTHER';

    public function label(): string
    {
        return match ($this) {
            self::International => 'International',
            self::Freelander => 'Freelander',
            self::Other => __('Other'),
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $case): array => [$case->value => $case->label()])->all();
    }
}
