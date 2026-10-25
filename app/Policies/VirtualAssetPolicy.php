<?php

namespace App\Policies;

use App\Models\User;
use App\Models\VirtualAsset;

/**
 * Rechte für virtuelle Assets – identisch zu den Geräten ({@see AssetPolicy}):
 * Lesen darf jeder innerhalb seines Mandanten, Anlegen/Ändern setzt „Geräte
 * verwalten" voraus, Löschen bleibt Mandanten- und globalen Administratoren
 * vorbehalten. Globale Administratoren kommen über Gate::before an allem vorbei.
 */
class VirtualAssetPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, VirtualAsset $asset): bool
    {
        return $user->tenant_id !== null && $user->tenant_id === $asset->tenant_id;
    }

    public function create(User $user): bool
    {
        return $user->mayManageAssets() && $user->tenant_id !== null;
    }

    public function update(User $user, VirtualAsset $asset): bool
    {
        return $user->mayManageAssets()
            && $user->tenant_id !== null
            && $user->tenant_id === $asset->tenant_id;
    }

    public function delete(User $user, VirtualAsset $asset): bool
    {
        return $user->rulesTenant($asset->tenant_id);
    }
}
