<?php

namespace App\Enums;

enum LocationActionEnum: string
{
    case Open = 'OPEN';
    case Start = 'START';
    case Pause = 'PAUSE';
    case Resume = 'RESUME';
    case Finish = 'FINISH';
    case Close = 'CLOSE';

    public function label(): string
    {
        return match ($this) {
            self::Open => __('Opening'),
            self::Start => __('Start'),
            self::Pause => __('Pause'),
            self::Resume => __('Resume'),
            self::Finish => __('Finish'),
            self::Close => __('Closing'),
        };
    }
}
