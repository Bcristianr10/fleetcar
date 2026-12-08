<?php

namespace App\Enums;

/** Motivos frecuentes de pausa. Se guarda el texto en inglés y se traduce al mostrar. */
enum PauseReasonEnum: string
{
    case WaitingForParts = 'Waiting for parts';
    case WaitingForAuthorization = 'Waiting for authorization';
    case Meal = 'Meal break';
    case EndOfShift = 'End of shift';
    case Emergency = 'Urgent job on another vehicle';

    public function label(): string
    {
        return __($this->value);
    }
}
