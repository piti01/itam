<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;

/**
 * Subresource-Integrity-Hashes für eigene (self-hosted) Assets.
 *
 * Liefert den sha384-Hash einer Datei unter public/, zwischengespeichert nach
 * Änderungszeit, sodass legitime Änderungen automatisch einen neuen Hash
 * ergeben. Verwendet in Views über die Blade-Direktive @integrity('js/x.js').
 *
 * Einordnung: Bei gleichem Ursprung und demselben (potenziell kompromittierten)
 * Server ist SRI kein Schutz gegen einen Angreifer, der Datei UND ausgeliefertes
 * HTML kontrolliert. Es sichert die Auslieferung gegen Verfälschung auf dem Weg
 * (Proxy/Cache) und dokumentiert die Integritätsabsicht. Der eigentliche Schutz
 * gegen fremde Skripte ist die CSP (script-src 'self').
 */
class AssetIntegrity
{
    /** sha384-Integrity-Wert für eine Datei relativ zu public/ (oder null). */
    public static function hash(string $relativePath): ?string
    {
        $path = public_path(ltrim($relativePath, '/'));

        if (! is_file($path)) {
            return null;
        }

        $key = 'sri:'.$relativePath.':'.@filemtime($path);

        return Cache::rememberForever($key, function () use ($path) {
            $digest = hash_file('sha384', $path, true);

            return 'sha384-'.base64_encode($digest);
        });
    }

    /** Fertiges HTML-Attribut ` integrity="…"` (oder leer). */
    public static function attribute(string $relativePath): string
    {
        $hash = self::hash($relativePath);

        return $hash ? ' integrity="'.e($hash).'"' : '';
    }
}
