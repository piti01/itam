<?php

namespace App\Http\Middleware;

use App\Support\Tenancy\TenantManager;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Setzt den Mandanten-Kontext anhand des angemeldeten Benutzers.
 * Admins werden uneingeschränkt geschaltet, Kunden auf ihren Mandanten begrenzt.
 */
class SetTenantContext
{
    public function __construct(protected TenantManager $tenants)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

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
