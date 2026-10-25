<?php

/*
|--------------------------------------------------------------------------
|  Sicherheits-Header (CSP u. a.)
|--------------------------------------------------------------------------
|  Wird von App\Http\Middleware\SecurityHeaders auf jede Web-Antwort gesetzt.
|
|  Zur CSP: script-src kommt ohne 'unsafe-inline' aus. Inline-Handler (onclick=…)
|  wurden auf addEventListener umgestellt (zentrales public/js/app.js), die
|  verbliebenen inline <script>-Blöcke tragen eine pro Request erzeugte Nonce
|  (Blade @cspNonce ↔ App\Support\Csp, in script-src über csp_nonce_directives
|  eingehängt). Eingeschleustes inline-JS ohne gültige Nonce wird so blockiert.
|
|  style-src trägt weiterhin bewusst 'unsafe-inline': die Views nutzen an vielen
|  Stellen inline style="…"-Attribute (Nonces greifen nur bei <style>-Elementen,
|  nicht bei Style-Attributen). Das ist der nächste, separat geplante Schritt.
*/

return [

    // CSP als Direktive => Liste erlaubter Quellen. Leere Liste = Direktive
    // ohne Wert (z. B. upgrade-insecure-requests).
    'csp' => [
        'default-src' => ["'self'"],
        'script-src' => ["'self'"],
        'style-src' => ["'self'", "'unsafe-inline'"],
        'img-src' => ["'self'", 'data:'],
        'font-src' => ["'self'"],
        'connect-src' => ["'self'"],
        'form-action' => ["'self'"],
        'frame-ancestors' => ["'none'"],
        'base-uri' => ["'none'"],
        'object-src' => ["'none'"],
        'upgrade-insecure-requests' => [],
    ],

    // In diese Direktiven hängt SecurityHeaders die pro Request erzeugte Nonce
    // ('nonce-…') ein. Muss zu den Blade-@cspNonce-Blöcken passen.
    'csp_nonce_directives' => ['script-src'],

    // Nur beobachten statt erzwingen (Content-Security-Policy-Report-Only).
    'csp_report_only' => env('CSP_REPORT_ONLY', false),

    // Weitere Header (Wert null => Header wird ausgelassen).
    'headers' => [
        'X-Content-Type-Options' => 'nosniff',
        'X-Frame-Options' => 'DENY',
        'Referrer-Policy' => 'strict-origin-when-cross-origin',
        'Cross-Origin-Opener-Policy' => 'same-origin',
        'Cross-Origin-Resource-Policy' => 'same-origin',
        'Permissions-Policy' => 'camera=(), microphone=(), geolocation=(), interest-cohort=()',
        // X-XSS-Protection bewusst auf 0 (der alte Auditor gilt als schädlich).
        'X-XSS-Protection' => '0',
    ],

    // HSTS nur über HTTPS senden (max-age in Sekunden). null => aus.
    'hsts' => env('HSTS_HEADER', 'max-age=31536000; includeSubDomains'),
];
