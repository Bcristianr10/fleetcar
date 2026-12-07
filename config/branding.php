<?php

return [

    // Carpetas dentro de public/. Se muestran todas sus imágenes, ordenadas por nombre.
    'logos' => [
        'light' => env('LOGOS_LIGHT_PATH', 'images/fleetcar/light'),
        'dark' => env('LOGOS_DARK_PATH', 'images/fleetcar/dark'),
    ],

    // Solo el nombre, sin símbolo (panel lateral).
    'wordmarks' => [
        'light' => 'images/fleetcar/wordmark/light',
        'dark' => 'images/fleetcar/wordmark/dark',
    ],

    // Solo el camión (login).
    'symbols' => [
        'light' => 'images/fleetcar/symbol/light',
        'dark' => 'images/fleetcar/symbol/dark',
    ],

];
