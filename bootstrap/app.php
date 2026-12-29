<?php

use App\Http\Middleware\EnsureUserIsAdmin;
use App\Http\Middleware\PreventBrowserCache;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SetLocale;
use App\Http\Middleware\SetTenantContext;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    /*
     * Bewusst ohne health-Route: Der Standardpfad /up ist als Kennzeichen
     * des eingesetzten Frameworks bekannt und wäre öffentlich erreichbar.
     * Die Überwachung kann stattdessen die Anmeldeseite abfragen.
     */
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Tenant-Kontext für jede Web-Anfrage setzen.
        $middleware->web(append: [
            SetLocale::class,
            SetTenantContext::class,
            PreventBrowserCache::class,
        ]);

        // Global statt nur in der web-Gruppe: So tragen auch Fehlerseiten und
        // Weiterleitungen zur Anmeldung die Sicherheits-Header.
        $middleware->append(SecurityHeaders::class);

        // Prüft bei jeder Anfrage den Passwort-Hash der Sitzung: Ein neues
        // Passwort beendet damit alle anderen Sitzungen des Benutzers.
        $middleware->authenticateSessions();

        // WICHTIG: Der Mandanten-Kontext muss NACH StartSession (Benutzer
        // bekannt) und VOR SubstituteBindings (Route-Model-Binding nutzt den
        // globalen TenantScope) laufen. Daher fest in die Prioritätsliste.
        $middleware->priority([
            \Illuminate\Foundation\Http\Middleware\HandlePrecognitiveRequests::class,
            \Illuminate\Cookie\Middleware\EncryptCookies::class,
            \Illuminate\Session\Middleware\StartSession::class,
            \Illuminate\View\Middleware\ShareErrorsFromSession::class,
            \Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests::class,
            \Illuminate\Routing\Middleware\ThrottleRequests::class,
            \Illuminate\Routing\Middleware\ThrottleRequestsWithRedis::class,
            \Illuminate\Contracts\Session\Middleware\AuthenticatesSessions::class,
            SetLocale::class,
            SetTenantContext::class,
            \Illuminate\Routing\Middleware\SubstituteBindings::class,
            \Illuminate\Auth\Middleware\Authorize::class,
        ]);

        // Benannte Middleware für Routen / Module.
        $middleware->alias([
            'admin' => EnsureUserIsAdmin::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
