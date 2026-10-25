<?php

use Illuminate\Support\Str;

return [

    'driver' => env('SESSION_DRIVER', 'database'),

    'lifetime' => (int) env('SESSION_LIFETIME', 120),

    'expire_on_close' => env('SESSION_EXPIRE_ON_CLOSE', false),

    /*
     * Sichere Vorgaben: Die folgenden Werte sind bewusst standardmäßig
     * eingeschaltet. Wer sie braucht (etwa lokale Entwicklung ohne HTTPS),
     * schaltet sie in der .env ausdrücklich ab. Ein vergessener Eintrag in
     * der .env führt so nie zu einer unsicheren Installation.
     */
    'encrypt' => env('SESSION_ENCRYPT', true),

    'files' => storage_path('framework/sessions'),

    'connection' => env('SESSION_CONNECTION'),

    'table' => env('SESSION_TABLE', 'sessions'),

    'store' => env('SESSION_STORE'),

    'lottery' => [2, 100],

    // Neutraler Name – der Cookie soll das eingesetzte Framework nicht verraten.
    'cookie' => env(
        'SESSION_COOKIE',
        Str::slug(env('APP_NAME', 'assetmanagement'), '_').'_session'
    ),

    'path' => env('SESSION_PATH', '/'),

    'domain' => env('SESSION_DOMAIN'),

    // Nur über HTTPS senden (siehe Hinweis oben zu den sicheren Vorgaben).
    'secure' => env('SESSION_SECURE_COOKIE', true),

    'http_only' => env('SESSION_HTTP_ONLY', true),

    'same_site' => env('SESSION_SAME_SITE', 'lax'),

    'partitioned' => env('SESSION_PARTITIONED_COOKIE', false),

];
