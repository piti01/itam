<?php

namespace App\Support\Tenancy;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/**
 * Globaler Query-Scope, der jede Abfrage automatisch auf den aktuellen
 * Mandanten einschränkt. Admins (unrestricted) werden NICHT gefiltert.
 *
 * Sicherheit: Ist kein Mandanten-Kontext gesetzt (und kein Admin),
 * liefert die Abfrage bewusst nichts zurück ("1 = 0"), statt versehentlich
 * fremde Daten preiszugeben.
 */
class TenantScope implements Scope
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

        $builder->where($model->getTable().'.tenant_id', $tenantId);
    }
}
