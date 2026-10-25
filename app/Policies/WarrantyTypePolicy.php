<?php

namespace App\Policies;

use App\Models\User;
use App\Models\WarrantyType;

/**
 * Garantie-/Supportformen sind Stammdaten: lesen darf jeder innerhalb seines
 * Mandanten (die Geräteansicht zeigt sie an), pflegen nur Mandanten- und
 * globale Administratoren. Letztere kommen über Gate::before an allem vorbei.
 */
class WarrantyTypePolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, WarrantyType $warrantyType): bool
    {
        // Globale Garantieformen (tenant_id NULL) darf jeder Mandant nutzen.
        return $warrantyType->tenant_id === null
            || ($user->tenant_id !== null && $user->tenant_id === $warrantyType->tenant_id);
    }

    public function create(User $user): bool
    {
        return $user->isTenantAdmin() && $user->tenant_id !== null;
    }

    public function update(User $user, WarrantyType $warrantyType): bool
    {
        return $user->rulesTenant($warrantyType->tenant_id);
    }

    public function delete(User $user, WarrantyType $warrantyType): bool
    {
        return $user->rulesTenant($warrantyType->tenant_id);
    }
}
