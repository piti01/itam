<?php

namespace App\Models;

use App\Support\Tenancy\BelongsToTenantOrGlobal;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Garantie-/Supportform eines Geräts (z. B. „24 Monate Vor-Ort-Austausch",
 * „5 Jahre Mission Critical 4 Std."). Geteilte Stammdaten: mandanteneigen oder
 * global (tenant_id NULL, vom System-Admin für alle Mandanten gepflegt) –
 * gängige Servicestufen einmal zentral, kundenspezifische je Mandant.
 */
class WarrantyType extends Model
{
    use BelongsToTenantOrGlobal, HasFactory;

    protected $fillable = [
        'tenant_id',
        'name',
        'description',
        'validity_months',
    ];

    protected function casts(): array
    {
        return [
            'validity_months' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        // Ändert sich die Gültigkeitsdauer, verschiebt sich das berechnete
        // Garantie-/Support-Ende aller Geräte mit dieser Form. Die Cache-Spalte
        // warranty_until wird daher neu geschrieben (ohne Mandantenfilter, weil
        // eine globale Form von mehreren Mandanten genutzt werden kann).
        static::saved(function (WarrantyType $type) {
            if ($type->wasChanged('validity_months')) {
                Asset::withoutGlobalScopes()
                    ->where('warranty_type_id', $type->id)
                    ->chunkById(500, fn ($assets) => $assets->each->save());
            }
        });
    }

    public function assets(): HasMany
    {
        return $this->hasMany(Asset::class);
    }

    /** Bezeichnung samt Zusatz, für Auswahllisten und die Geräteansicht. */
    public function fullLabel(): string
    {
        return $this->description
            ? $this->name.' – '.$this->description
            : $this->name;
    }
}
