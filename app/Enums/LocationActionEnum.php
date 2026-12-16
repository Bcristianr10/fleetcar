<?php

namespace App\Enums;

enum LocationActionEnum: string
{
    case Open = 'OPEN';
    case Arrive = 'ARRIVE';
    case Start = 'START';
    case Pause = 'PAUSE';
    case Resume = 'RESUME';
    case Finish = 'FINISH';
    case Close = 'CLOSE';

    /** Color del pin en el mapa de la orden. */
    public function color(): string
    {
        return match ($this) {
            self::Start => 'danger',
            self::Pause => 'warning',
            self::Resume => 'info',
            self::Finish, self::Close => 'success',
            default => 'primary',
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Open => __('Opening'),
            self::Arrive => __('Arrival'),
            self::Start => __('Start'),
            self::Pause => __('Pause'),
            self::Resume => __('Resume'),
            self::Finish => __('Finish'),
            self::Close => __('Closing'),
        };
    }
}
