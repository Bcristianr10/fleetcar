<?php

namespace App\Http\Controllers;

use Illuminate\Support\Carbon;

abstract class Controller
{
    /** Fecha desde la que se listan los registros terminados (por defecto, 6 meses). */
    protected function since(): Carbon
    {
        $value = (string) request()->query('since');

        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) === 1 ? Carbon::parse($value)->startOfDay() : today()->subMonths(6);
    }

    //
}
