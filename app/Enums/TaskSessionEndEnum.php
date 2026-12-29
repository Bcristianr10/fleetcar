<?php

namespace App\Enums;

/** Cómo terminó el tramo de trabajo de un mecánico en una tarea. */
enum TaskSessionEndEnum: string
{
    case Paused = 'PAUSED';
    case HandedOff = 'HANDED_OFF';
    case Done = 'DONE';

    public function label(): string
    {
        return match ($this) {
            self::Paused => __('Paused'),
            self::HandedOff => __('Taken over by another mechanic'),
            self::Done => __('Done'),
        };
    }
}
