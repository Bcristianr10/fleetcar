<?php

namespace App\Enums;

/** Posiciones fijas de una pieza: la alerta anterior se cierra solo si coincide la posición. */
enum PartPositionEnum: string
{
    case FrontLeft = 'Front left';
    case FrontRight = 'Front right';
    case RearLeftOuter = 'Rear left outer';
    case RearLeftInner = 'Rear left inner';
    case RearRightInner = 'Rear right inner';
    case RearRightOuter = 'Rear right outer';
    case FrontAxle = 'Front axle';
    case RearAxle = 'Rear axle';
    case Engine = 'Engine';
    case Transmission = 'Transmission';
    case Cabin = 'Cabin';

    public function label(): string
    {
        return __($this->value);
    }
}
