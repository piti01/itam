<?php

namespace App\Policies;

use App\Models\Tenant;
use App\Models\User;

/**
 * Mandantenverwaltung ist rein administrativ. Für Kunden komplett gesperrt
 * (Admins werden über Gate::before durchgelassen).
 */
class TenantPolicy
{
    public function viewAny(User $user): bool
    {
        return false;
    }

    public function view(User $user, Tenant $tenant): bool
    {
        return false;
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Tenant $tenant): bool
    {
        return false;
    }

    public function delete(User $user, Tenant $tenant): bool
    {
        return false;
    }
}
