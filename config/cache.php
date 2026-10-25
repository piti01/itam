<?php

use Illuminate\Support\Str;

return [

    'default' => env('CACHE_STORE', 'database'),

    /*
    |--------------------------------------------------------------------
    |  Zulässige Klassen beim Auslesen des Caches
    |--------------------------------------------------------------------
    |  false = es werden überhaupt keine PHP-Objekte aus dem Cache
    |  entpackt. Das nimmt einer sogenannten Gadget-Chain die Grundlage:
    |  Wer den APP_KEY erbeutet und Cache-Einträge unterschieben kann,
    |  könnte sonst über __wakeup()/__destruct() vorhandener Klassen Code
    |  zur Ausführung bringen.
    |
    |  Die Anwendung legt ausschließlich Skalare und Arrays im Cache ab.
    |  Sollte später einmal ein Objekt zwischengespeichert werden, ist hier
    |  eine ausdrückliche Liste der erlaubten Klassen einzutragen.
    */
    'serializable_classes' => false,

    'stores' => [

        'array' => [
            'driver' => 'array',
            'serialize' => false,
        ],

        'database' => [
            'driver' => 'database',
            'connection' => env('DB_CACHE_CONNECTION'),
            'table' => env('DB_CACHE_TABLE', 'cache'),
            'lock_connection' => env('DB_CACHE_LOCK_CONNECTION'),
            'lock_table' => env('DB_CACHE_LOCK_TABLE'),
        ],

        'file' => [
            'driver' => 'file',
            'path' => storage_path('framework/cache/data'),
            'lock_path' => storage_path('framework/cache/data'),
        ],

    ],

    'prefix' => env('CACHE_PREFIX', Str::slug(env('APP_NAME', 'laravel'), '_').'_cache_'),

];
