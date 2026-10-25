<?php

return [

    'name' => env('APP_NAME', 'IT-Assetmanagement'),

    'env' => env('APP_ENV', 'production'),

    'debug' => (bool) env('APP_DEBUG', false),

    'url' => env('APP_URL', 'http://localhost'),

    'timezone' => env('APP_TIMEZONE', 'Europe/Berlin'),

    'locale' => env('APP_LOCALE', 'de'),

    // Deutsch ist die vollständigste Sprachdatei und damit der Rückfall,
    // falls in einer Übersetzung ein Schlüssel fehlt.
    'fallback_locale' => env('APP_FALLBACK_LOCALE', 'de'),

    'faker_locale' => env('APP_FAKER_LOCALE', 'de_DE'),

    'cipher' => 'AES-256-CBC',

    'key' => env('APP_KEY'),

    'previous_keys' => [
        ...array_filter(
            explode(',', env('APP_PREVIOUS_KEYS', ''))
        ),
    ],

    'maintenance' => [
        'driver' => env('APP_MAINTENANCE_DRIVER', 'file'),
        'store' => env('APP_MAINTENANCE_STORE', 'database'),
    ],

];
