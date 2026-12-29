<?php

namespace App\Http\Middleware;

use App\Support\Tenancy\TenantManager;
use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Setzt den Mandanten-Kontext anhand des angemeldeten Benutzers.
 * Admins werden uneingeschränkt geschaltet, Kunden auf ihren Mandanten begrenzt.
 * Wird ein Mandant deaktiviert, endet hier die laufende Sitzung seiner Benutzer.
 */
class SetTenantContext
{
    public function __construct(protected TenantManager $tenants)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user?->isLockedOut()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            throw new AuthenticationException(redirectTo: route('login'));
        }

        if ($user) {
            if ($user->isAdmin()) {
                $this->tenants->setUnrestricted(true);
            } else {
                $this->tenants->setTenantId($user->tenant_id);
            }
        }

        return $next($request);
    }
}
