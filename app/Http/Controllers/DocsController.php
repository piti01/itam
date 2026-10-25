<?php

namespace App\Http\Controllers;

/**
 * Nutzerdokumentation (Anleitung/Hilfe).
 *
 * Reine Leseansicht: eine Seite mit dauerhaft sichtbarem Inhaltsverzeichnis und
 * clientseitiger Volltextsuche (public: siehe docs/show.blade.php). Die Inhalte
 * liegen als sprachspezifische Blade-Partials (docs/content-de, docs/content-en)
 * vor; die Anzeigesprache steckt bereits in app()->getLocale() (SetLocale-
 * Middleware: Benutzereinstellung → Sitzung → Browservorgabe).
 */
class DocsController extends Controller
{
    public function show()
    {
        $locale = in_array(app()->getLocale(), ['de', 'en'], true)
            ? app()->getLocale()
            : config('app.fallback_locale', 'de');

        return view('docs.show', ['locale' => $locale]);
    }
}
