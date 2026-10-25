<?php

namespace App\Policies;

use App\Models\Location;
use App\Models\User;

class LocationPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Location $location): bool
    {
        // Globale Standorte (tenant_id NULL) darf jeder Mandant nutzen.
        return $location->tenant_id === null
            || ($user->tenant_id !== null && $user->tenant_id === $location->tenant_id);
    }

    public function create(User $user): bool
    {
        return $user->isTenantAdmin() && $user->tenant_id !== null;
    }

    public function update(User $user, Location $location): bool
    {
        return $user->rulesTenant($location->tenant_id);
    }

    public function delete(User $user, Location $location): bool
    {
        return $user->rulesTenant($location->tenant_id);
    }
}
