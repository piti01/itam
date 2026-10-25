<?php

namespace App\Models;

use App\Support\Tenancy\BelongsToTenantOrGlobal;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Kategorie (z.B. Notebook, Drucker, oder „Betriebssystem", „SaaS").
 * Geteilte Stammdaten: entweder mandanteneigen oder global (tenant_id NULL,
 * vom System-Admin gepflegt und für alle Mandanten nutzbar). Die
 * Sichtbarkeitsgruppe `type` steuert, ob die Kategorie für Hardware, für
 * virtuelle Assets oder für beide auswählbar ist.
 */
class Category extends Model
{
    use BelongsToTenantOrGlobal, HasFactory;

    /** Auswählbare Sichtbarkeitsgruppen. */
    public const TYPES = ['hardware', 'virtual', 'both'];

    protected $fillable = [
        'tenant_id',
        'name',
        'type',
    ];

    public function assets(): HasMany
    {
        return $this->hasMany(Asset::class);
    }

    public function virtualAssets(): HasMany
    {
        return $this->hasMany(VirtualAsset::class);
    }

    public function typeLabel(): string
    {
        return __("catalog.scope_{$this->type}");
    }

    /** Kategorien, die für die angegebene Gruppe („hardware"/„virtual") gelten. */
    public function scopeForKind(Builder $query, string $kind): Builder
    {
        return $query->whereIn('type', [$kind, 'both']);
    }
}
