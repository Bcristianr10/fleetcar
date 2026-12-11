<?php

namespace App\Enums;

/** Segmentación de la flota. */
enum AssetCategoryEnum: string
{
    case Tractor = 'TRACTOR';
    case Chassis = 'CHASSIS';
    case Generator = 'GENERATOR';
    case Heavy = 'HEAVY';
    case Light = 'LIGHT';

    public function label(): string
    {
        return match ($this) {
            self::Tractor => __('Tractor units'),
            self::Chassis => __('Chassis'),
            self::Generator => __('Generators'),
            self::Heavy => __('Heavy equipment'),
            self::Light => __('Light vehicles'),
        };
    }

    /** Cómo se mide el uso si no se indica otra cosa. */
    public function defaultMeter(): MeterTypeEnum
    {
        return match ($this) {
            self::Generator, self::Heavy => MeterTypeEnum::Hours,
            self::Chassis => MeterTypeEnum::None,
            default => MeterTypeEnum::Km,
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $case): array => [$case->value => $case->label()])->all();
    }
}
