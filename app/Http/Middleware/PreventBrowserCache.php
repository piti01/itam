<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Verhindert, dass der Browser Seiten des angemeldeten Bereichs zwischenspeichert.
 *
 * Ohne diese Header liefert der Zurück-Button nach dem Abmelden noch die
 * zuletzt besuchten Seiten aus dem Verlaufs-Cache („bfcache") – die Daten
 * wären für den nächsten Benutzer am selben Gerät sichtbar.
 *
 * Betrifft ausschließlich Antworten an angemeldete Benutzer. Öffentliche
 * Seiten (Anmeldung, Rechtstexte) und Dateien unter /storage bleiben
 * zwischenspeicherbar.
 */
class PreventBrowserCache
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! $request->user()) {
            return $response;
        }

        $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0, private');
        $response->headers->set('Pragma', 'no-cache');
        $response->headers->set('Expires', '0');

        return $response;
    }
}
