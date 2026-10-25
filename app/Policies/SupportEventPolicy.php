<?php

namespace App\Policies;

use App\Models\SupportEvent;
use App\Models\User;

/**
 * Supporthistorie: Lesen im eigenen Mandanten für alle,
 * Anlegen/Ändern über das Einzelrecht „Supporteinträge anlegen",
 * Löschen nur für Mandanten- und globale Administratoren.
 */
class SupportEventPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, SupportEvent $event): bool
    {
        return $user->tenant_id !== null && $user->tenant_id === $event->tenant_id;
    }

    public function create(User $user): bool
    {
        return $user->mayManageSupport() && $user->tenant_id !== null;
    }

    public function update(User $user, SupportEvent $event): bool
    {
        return $user->mayManageSupport()
            && $user->tenant_id !== null
            && $user->tenant_id === $event->tenant_id;
    }

    public function delete(User $user, SupportEvent $event): bool
    {
        return $user->rulesTenant($event->tenant_id);
    }
}
