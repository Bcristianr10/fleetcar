<?php

namespace App\Enums;

/** Idiomas disponibles. Cada nombre se muestra en su propio idioma. */
enum LocaleEnum: string
{
    case En = 'en';
    case Es = 'es';

    public function label(): string
    {
        return match ($this) {
            self::En => 'English',
            self::Es => 'Español',
        };
    }
}
