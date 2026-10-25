<?php

namespace App\Support\Tenancy;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/**
 * Wie {@see TenantScope}, aber für geteilte Stammdaten (Kategorien, Standorte,
 * Garantieformen, Vorlagen): ein Datensatz mit tenant_id = NULL ist „global"
 * und für JEDEN Mandanten sichtbar, zusätzlich zu dessen eigenen Datensätzen.
 *
 *  - Admin (unrestricted): keine Einschränkung – sieht alle globalen und alle
 *    mandanteneigenen Datensätze.
 *  - Kunde/Mandanten-Admin: eigene (tenant_id = X) UND globale (tenant_id NULL).
 *  - Kein Kontext und kein Admin: bewusst nichts ("1 = 0").
 */
class GlobalOrTenantScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        $manager = app(TenantManager::class);

        if ($manager->isUnrestricted()) {
            return;
        }

        $tenantId = $manager->tenantId();

        if ($tenantId === null) {
            $builder->whereRaw('1 = 0');

            return;
        }

        $table = $model->getTable();

        $builder->where(function (Builder $query) use ($table, $tenantId) {
            $query->where($table.'.tenant_id', $tenantId)
                ->orWhereNull($table.'.tenant_id');
        });
    }
}
