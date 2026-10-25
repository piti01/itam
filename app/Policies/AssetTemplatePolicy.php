<?php

namespace App\Policies;

use App\Models\AssetTemplate;
use App\Models\User;

/**
 * Vorlagen sind rein administrativ (Admins via Gate::before). Entspricht der
 * früheren DeviceTemplatePolicy, gilt jetzt für Hardware wie virtuelle Vorlagen.
 */
class AssetTemplatePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isTenantAdmin();
    }

    public function view(User $user, AssetTemplate $template): bool
    {
        // Globale Vorlagen (tenant_id NULL) darf jeder Mandanten-Admin lesen
        // und beim Erfassen nutzen; ändern kann sie nur der System-Admin.
        return $template->tenant_id === null
            ? $user->isTenantAdmin()
            : $user->rulesTenant($template->tenant_id);
    }

    public function create(User $user): bool
    {
        return $user->isTenantAdmin() && $user->tenant_id !== null;
    }

    public function update(User $user, AssetTemplate $template): bool
    {
        return $user->rulesTenant($template->tenant_id);
    }

    public function delete(User $user, AssetTemplate $template): bool
    {
        return $user->rulesTenant($template->tenant_id);
    }
}
