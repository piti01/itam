<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Lässt nur Administratoren passieren. Schützt Verwaltungs-Routen
 * (Mandanten, Benutzer) zusätzlich zu den Policies.
 */
class EnsureUserIsAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! $user->isAdmin()) {
            abort(403, 'Dieser Bereich ist Administratoren vorbehalten.');
        }

        return $next($request);
    }
}
