<?php

namespace App\Enums;

enum LocationActionEnum: string
{
    case Start = 'START';
    case Pause = 'PAUSE';
    case Resume = 'RESUME';
    case Finish = 'FINISH';

    public function label(): string
    {
        return match ($this) {
            self::Start => __('Start'),
            self::Pause => __('Pause'),
            self::Resume => __('Resume'),
            self::Finish => __('Finish'),
        };
    }
}
