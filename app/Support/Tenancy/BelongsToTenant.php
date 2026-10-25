<?php

namespace App\Support\Tenancy;

use App\Models\Tenant;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Macht ein Modell mandantenfähig:
 *  - hängt den globalen TenantScope an (automatische Filterung),
 *  - setzt beim Anlegen automatisch die tenant_id aus dem Kontext,
 *  - stellt die tenant()-Beziehung bereit.
 */
trait BelongsToTenant
{
    public static function bootBelongsToTenant(): void
    {
        static::addGlobalScope(new TenantScope);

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

    /** Abfrage ohne Mandantenfilter (nur bewusst in Admin-Kontexten verwenden). */
    public static function withoutTenantScope(): \Illuminate\Database\Eloquent\Builder
    {
        return static::withoutGlobalScope(TenantScope::class);
    }
}
