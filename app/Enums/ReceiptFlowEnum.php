<?php

namespace App\Enums;

/** Cómo llega la mercancía de una orden de compra. */
enum ReceiptFlowEnum: string
{
    case Bulk = 'BULK';
    case Local = 'LOCAL';

    public function label(): string
    {
        return match ($this) {
            self::Bulk => __('Bulk or container'),
            self::Local => __('Local purchase'),
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $case): array => [$case->value => $case->label()])->all();
    }
}
