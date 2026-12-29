<?php

namespace App\Models;

use App\Models\Concerns\InventoryItem;
use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Gerät / Asset – das zentrale Inventarobjekt.
 *
 *  - public_id:  öffentliche, nicht erratbare UUID für den QR-Code-Link.
 *  - asset_tag:  menschenlesbare Inventar-Nummer auf dem Etikett (z.B. AM-000123).
 */
class Asset extends Model
{
    use BelongsToTenant, HasFactory, InventoryItem;

    protected const TAG_CONFIG = 'asset_tag';

    protected const END_COLUMN = 'warranty_until';

    protected $fillable = [
        'tenant_id',
        'category_id',
        'location_id',
        'asset_tag',
        'public_id',
        'name',
        'manufacturer',
        'model',
        'serial_number',
        'status',
        'assigned_to',
        'purchase_date',
        'warranty_type_id',
        'purchase_price',
        'notes',
    ];

    /*
     * warranty_until ist bewusst NICHT beschreibbar: Das Garantie-/Support-Ende
     * wird ausschließlich aus der Garantieform (Kaufdatum + Gültigkeitsdauer)
     * abgeleitet und beim Speichern in die Spalte zwischengeschrieben (Cache).
     * Siehe computeWarrantyUntil() und das saving-Event.
     */

    protected function casts(): array
    {
        return [
            'purchase_date' => 'date',
            'warranty_until' => 'date',
            'purchase_price' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        // Garantie-/Support-Ende immer aus der Garantieform ableiten und in die
        // Cache-Spalte schreiben – bei jedem Anlegen und Speichern.
        static::saving(function (Asset $asset) {
            $asset->warranty_until = $asset->computeWarrantyUntil();
        });
    }

    /**
     * Garantie-/Support-Ende, abgeleitet aus der gewählten Garantieform:
     * Kaufdatum + hinterlegte Gültigkeitsdauer (Monate). Ohne Garantieform,
     * ohne hinterlegte Dauer oder ohne Kaufdatum gibt es kein Ende (null).
     *
     * Gibt es den Tag im Zielmonat nicht, gilt dessen letzter (31.08. + 6 Monate = 28.02.).
     *
     * Das Ergebnis ist zeitlich stabil (verschiebt sich nicht von Tag zu Tag)
     * und wird in warranty_until zwischengespeichert, damit die Auslauf-Abfragen
     * (scopeSupportExpiring, Support-Übersicht, Dashboard) einfache, indizierte
     * SQL-Filter bleiben und nicht bei jedem Aufruf über alle Geräte rechnen.
     */
    public function computeWarrantyUntil(): ?\Illuminate\Support\Carbon
    {
        if (! $this->warranty_type_id || ! $this->purchase_date) {
            return null;
        }

        // Ohne Mandantenfilter laden: Das saving-Event läuft in beliebigem
        // Kontext (z. B. Admin legt für einen anderen Mandanten an, oder der
        // Pfleg-Command ohne Sitzung); die Garantieform-Zugehörigkeit ist
        // bereits validiert.
        $type = WarrantyType::withoutGlobalScopes()->find($this->warranty_type_id);

        if (! $type || ! $type->validity_months) {
            return null;
        }

        return $this->purchase_date->copy()->addMonthsNoOverflow($type->validity_months);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    /** Vereinbarte Garantie-/Supportform (Vorlage des Mandanten). */
    public function warrantyType(): BelongsTo
    {
        return $this->belongsTo(WarrantyType::class);
    }

    public function supportEvents(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(SupportEvent::class)->orderByDesc('occurred_on')->orderByDesc('id');
    }

    /** Verknüpfte virtuelle Assets (Software/Cloud), die auf diesem Gerät laufen. */
    public function virtualAssets(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(VirtualAsset::class, 'asset_virtual_asset')->withTimestamps();
    }

    public function ageInYears(): ?int
    {
        if (! $this->purchase_date) {
            return null;
        }

        return (int) abs($this->purchase_date->diffInYears(now()));
    }

    /** Geräte, die älter als $years Jahre sind (nach Kaufdatum). */
    public function scopeOlderThan(Builder $query, int $years): Builder
    {
        return $query->whereNotNull('purchase_date')
            ->where('purchase_date', '<=', now()->subYears($years));
    }

    public function statusLabel(): string
    {
        return __("status.{$this->status}");
    }

    public function statusBadge(): string
    {
        return config("assetmanagement.statuses.{$this->status}.badge", 'badge-gray');
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);

        if ($term === '') {
            return $query;
        }

        $like = '%'.addcslashes($term, '\\\\%_').'%';

        return $query->where(function (Builder $q) use ($like) {
            $q->where('name', 'like', $like)
                ->orWhere('asset_tag', 'like', $like)
                ->orWhere('serial_number', 'like', $like)
                ->orWhere('manufacturer', 'like', $like)
                ->orWhere('model', 'like', $like)
                ->orWhere('assigned_to', 'like', $like);
        });
    }
}
