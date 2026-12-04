<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Would you like the install button to appear on all pages?
      Set true/false
    |--------------------------------------------------------------------------
    */

    'install-button' => true,

    /*
    |--------------------------------------------------------------------------
    | PWA Manifest Configuration
    |--------------------------------------------------------------------------
    |  php artisan erag:update-manifest
    */

    'manifest' => [
        'name' => 'Maintenance App',
        'short_name' => 'Maintenance',
        'id' => '/',
        'scope' => '/',
        'lang' => 'en',
        'background_color' => '#f5f6f8',
        'display' => 'standalone',
        'description' => 'Maintenance request portal.',
        'theme_color' => '#0b1f3a',
        // The first icon is also used by the package as apple-touch-icon.
        'icons' => [
            [
                'src' => 'images/icons/apple-touch-icon-180.png',
                'sizes' => '180x180',
                'type' => 'image/png',
            ],
            [
                'src' => 'images/icons/icon-192.png',
                'sizes' => '192x192',
                'type' => 'image/png',
            ],
            [
                'src' => 'images/icons/icon-512.png',
                'sizes' => '512x512',
                'type' => 'image/png',
            ],
            [
                'src' => 'images/icons/icon-maskable-512.png',
                'sizes' => '512x512',
                'type' => 'image/png',
                'purpose' => 'maskable',
            ],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Debug Configuration
    |--------------------------------------------------------------------------
    | Toggles the application's debug mode based on the environment variable
    */

    'debug' => env('APP_DEBUG', false),

    /*
    |--------------------------------------------------------------------------
    | Livewire Integration
    |--------------------------------------------------------------------------
    | Set to true if you're using Livewire in your application to enable
    | Livewire-specific PWA optimizations or features.
    */

    'livewire-app' => false,
];
