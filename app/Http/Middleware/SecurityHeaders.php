<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Setzt Content-Security-Policy und weitere Sicherheits-Header auf jede
 * Web-Antwort. Konfiguration in config/security.php.
 *
 * Die CSP ist die eigentliche Verteidigung gegen eingeschleustes/fremdes
 * JavaScript – wichtig als Ergänzung zur clientseitigen Produkt-Key-
 * Verschlüsselung (die ein manipuliertes Skript sonst aushebeln könnte).
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        /** @var Response $response */
        $response = $next($request);

        // Auf binäre Streams (Downloads) keine CSP nötig/erwünscht.
        if ($response instanceof \Symfony\Component\HttpFoundation\BinaryFileResponse
            || $response instanceof \Symfony\Component\HttpFoundation\StreamedResponse) {
            return $response;
        }

        $headers = $response->headers;

        // Content-Security-Policy zusammenbauen.
        if ($csp = $this->buildCsp()) {
            $name = config('security.csp_report_only')
                ? 'Content-Security-Policy-Report-Only'
                : 'Content-Security-Policy';
            $headers->set($name, $csp);
        }

        // Weitere statische Header.
        foreach ((array) config('security.headers', []) as $key => $value) {
            if ($value !== null && ! $headers->has($key)) {
                $headers->set($key, $value);
            }
        }

        // HSTS nur über gesicherte Verbindungen.
        if ($request->isSecure() && ($hsts = config('security.hsts'))) {
            $headers->set('Strict-Transport-Security', $hsts);
        }

        return $response;
    }

    private function buildCsp(): string
    {
        // Dieselbe Nonce, die die Views über @cspNonce in ihre inline
        // <script>-Blöcke schreiben (lazy erzeugt, pro Request stabil).
        $nonceDirectives = (array) config('security.csp_nonce_directives', []);
        $nonce = $nonceDirectives ? app(\App\Support\Csp::class)->nonce() : null;

        $parts = [];

        foreach ((array) config('security.csp', []) as $directive => $sources) {
            $sources = (array) $sources;

            if ($nonce !== null && in_array($directive, $nonceDirectives, true)) {
                $sources[] = "'nonce-".$nonce."'";
            }

            $parts[] = empty($sources)
                ? $directive
                : $directive.' '.implode(' ', $sources);
        }

        return implode('; ', $parts);
    }
}
