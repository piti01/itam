<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Legt die Anzeigesprache für die laufende Anfrage fest.
 *
 * Rangfolge – die erste zutreffende Regel gewinnt:
 *   1. Einstellung des angemeldeten Benutzers (überschreibt immer alles)
 *   2. Auswahl auf der Anmeldeseite, in der Sitzung gemerkt
 *   3. Browservorgabe (Accept-Language), sofern wir die Sprache liefern
 *   4. Rückfall auf die erste konfigurierte Sprache (Deutsch)
 */
class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $supported = array_keys(config('assetmanagement.locales'));

        // Ausdrückliche Wahl per ?lang= (Sprachumschalter) für die Sitzung merken.
        $chosen = $request->query('lang');
        if (is_string($chosen) && in_array($chosen, $supported, true)) {
            $request->session()->put('locale', $chosen);
        }

        app()->setLocale($this->resolve($request, $supported));

        return $next($request);
    }

    protected function resolve(Request $request, array $supported): string
    {
        // 1. Persönliche Einstellung schlägt Browser und Sitzung.
        $user = $request->user();
        if ($user?->locale && in_array($user->locale, $supported, true)) {
            return $user->locale;
        }

        // 2. Auswahl auf der Anmeldeseite.
        $session = $request->session()->get('locale');
        if (is_string($session) && in_array($session, $supported, true)) {
            return $session;
        }

        /*
         * 3. Browservorgabe. getPreferredLanguage() liefert bei fehlender
         *    Übereinstimmung den ersten Eintrag der Liste – damit ist der
         *    Rückfall auf Deutsch (Punkt 4) bereits abgedeckt.
         */
        return $request->getPreferredLanguage($supported) ?? $supported[0];
    }
}
