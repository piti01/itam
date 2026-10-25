<?php

namespace App\Support\Tenancy;

use App\Models\Tenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Macht ein Modell zu geteilten Stammdaten:
 *  - hängt den {@see GlobalOrTenantScope} an (eigene + globale Datensätze),
 *  - setzt beim Anlegen die tenant_id aus dem Kontext (Kunde/Mandanten-Admin →
 *    eigener Mandant; globaler Admin ohne Kontext → NULL = global),
 *  - stellt die tenant()-Beziehung und Helfer bereit.
 *
 * Unterschied zu {@see BelongsToTenant}: dort ist ein Datensatz genau einem
 * Mandanten zugeordnet; hier bedeutet tenant_id = NULL „für alle Mandanten".
 */
trait BelongsToTenantOrGlobal
{
    public static function bootBelongsToTenantOrGlobal(): void
    {
        static::addGlobalScope(new GlobalOrTenantScope);

        static::creating(function ($model) {
            if (empty($model->tenant_id)) {
                $tenantId = app(TenantManager::class)->tenantId();

                if ($tenantId !== null) {
                    $model->tenant_id = $tenantId;
                }
            }
        });
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    /** Globaler Datensatz (vom System-Admin gepflegt, für alle Mandanten)? */
    public function isGlobal(): bool
    {
        return $this->tenant_id === null;
    }

    /** Abfrage ohne den Global-/Mandantenfilter (nur bewusst in Admin-Kontexten). */
    public static function withoutTenantScope(): Builder
    {
        return static::withoutGlobalScope(GlobalOrTenantScope::class);
    }
}
