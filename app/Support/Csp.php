<?php

namespace App\Support;

/**
 * Trägt die pro Request einmalige CSP-Nonce.
 *
 * Als Singleton registriert (App\Providers\AppServiceProvider), also eine
 * Instanz je HTTP-Anfrage. Der Wert wird beim ersten Zugriff erzeugt und
 * gemerkt, damit die Views (Blade-Direktive @cspNonce) und der
 * Content-Security-Policy-Header (App\Http\Middleware\SecurityHeaders)
 * garantiert dieselbe Nonce verwenden – sonst würde der Browser die inline
 * <script>-Blöcke blockieren.
 */
class Csp
{
    private ?string $nonce = null;

    /** Base64-kodierte 128-bit-Nonce, stabil innerhalb einer Anfrage. */
    public function nonce(): string
    {
        return $this->nonce ??= base64_encode(random_bytes(16));
    }
}
