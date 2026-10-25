<?php

namespace App\Models;

use App\Support\Tenancy\BelongsToTenantOrGlobal;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Standort / Einsatzort eines Geräts (z.B. Büro Nord, Lager, Homeoffice).
 * Geteilte Stammdaten: mandanteneigen oder global (tenant_id NULL, vom
 * System-Admin gepflegt und für alle Mandanten nutzbar).
 */
class Location extends Model
{
    use BelongsToTenantOrGlobal, HasFactory;

    protected $fillable = [
        'tenant_id',
        'name',
        'address',
    ];

    public function assets(): HasMany
    {
        return $this->hasMany(Asset::class);
    }
}
