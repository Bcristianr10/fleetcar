<?php

namespace App\Enums;

enum TaskStatusEnum: string
{
    case Pending = 'PENDING';
    case InProgress = 'IN_PROGRESS';
    case Paused = 'PAUSED';
    case Done = 'DONE';

    public function label(): string
    {
        return match ($this) {
            self::Pending => __('Pending'),
            self::InProgress => __('In progress'),
            self::Paused => __('Paused'),
            self::Done => __('Done'),
        };
    }
}
