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

    public function icon(): string
    {
        return match ($this) {
            self::Open => 'fa-folder-open',
            self::Start => 'fa-play',
            self::Pause => 'fa-pause',
            self::Resume => 'fa-forward',
            self::Finish => 'fa-flag-checkered',
            self::Close => 'fa-lock',
        };
    }

    public function color(): string
    {
        return match ($this) {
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
            self::Start => __('Start'),
            self::Pause => __('Pause'),
            self::Resume => __('Resume'),
            self::Finish => __('Finish'),
            self::Close => __('Closing'),
        };
    }
}
