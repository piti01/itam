<?php

namespace App\Policies;

use App\Models\Asset;
use App\Models\User;

/**
 * Lesen darf jeder Benutzer innerhalb seines Mandanten.
 * Anlegen/Ändern setzt das Einzelrecht „Geräte verwalten" voraus,
 * Löschen bleibt Mandanten- und globalen Administratoren vorbehalten.
 * Globale Administratoren kommen über Gate::before an allem vorbei.
 */
class AssetPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Asset $asset): bool
    {
        return $user->tenant_id !== null && $user->tenant_id === $asset->tenant_id;
    }

    public function create(User $user): bool
    {
        return $user->mayManageAssets() && $user->tenant_id !== null;
    }

    public function update(User $user, Asset $asset): bool
    {
        return $user->mayManageAssets()
            && $user->tenant_id !== null
            && $user->tenant_id === $asset->tenant_id;
    }

    public function delete(User $user, Asset $asset): bool
    {
        return $user->rulesTenant($asset->tenant_id);
    }
}
