<?php

namespace App\Models;

use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * Gerät / Asset – das zentrale Inventarobjekt.
 *
 *  - public_id:  öffentliche, nicht erratbare UUID für den QR-Code-Link.
 *  - asset_tag:  menschenlesbare Inventar-Nummer auf dem Etikett (z.B. AM-000123).
 */
class Asset extends Model
{
    use BelongsToTenant, HasFactory;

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
        static::creating(function (Asset $asset) {
            if (empty($asset->public_id)) {
                $asset->public_id = (string) Str::uuid();
            }
        });

        // Garantie-/Support-Ende immer aus der Garantieform ableiten und in die
        // Cache-Spalte schreiben – bei jedem Anlegen und Speichern.
        static::saving(function (Asset $asset) {
            $asset->warranty_until = $asset->computeWarrantyUntil();
        });

        // asset_tag aus der ID ableiten, sofern nicht manuell vergeben.
        static::created(function (Asset $asset) {
            if (empty($asset->asset_tag)) {
                $asset->asset_tag = $asset->generateAssetTag();
                $asset->saveQuietly();
            }
        });
    }

    /**
     * Garantie-/Support-Ende, abgeleitet aus der gewählten Garantieform:
     * Kaufdatum + hinterlegte Gültigkeitsdauer (Monate). Ohne Garantieform,
     * ohne hinterlegte Dauer oder ohne Kaufdatum gibt es kein Ende (null).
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

        return $this->purchase_date->copy()->addMonths($type->validity_months);
    }

    public function generateAssetTag(): string
    {
        // Präfix des Mandanten, sonst der Systemstandard aus der Config.
        $prefix = $this->tenant?->asset_tag_prefix
            ?: config('assetmanagement.asset_tag.prefix', 'AM');

        $pad = (int) config('assetmanagement.asset_tag.pad', 6);

        return sprintf('%s-%s', $prefix, str_pad((string) $this->id, $pad, '0', STR_PAD_LEFT));
    }

    /** Routenbindung über die öffentliche UUID (QR-Link), nicht über die numerische ID. */
    public function getRouteKeyName(): string
    {
        return 'public_id';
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

    /**
     * Support-/Garantieende. Bemessungsgrundlage für die Auslauf-Übersicht
     * ist das Garantiedatum.
     */
    public function supportEndsOn(): ?\Illuminate\Support\Carbon
    {
        return $this->warranty_until;
    }

    public function supportState(): string
    {
        $end = $this->supportEndsOn();

        if (! $end) {
            return 'unknown';
        }

        if ($end->isPast()) {
            return 'expired';
        }

        $days = (int) config('assetmanagement.support_warning_days', 90);

        return $end->lessThanOrEqualTo(now()->addDays($days)) ? 'soon' : 'active';
    }

    public function ageInYears(): ?int
    {
        if (! $this->purchase_date) {
            return null;
        }

        return (int) abs($this->purchase_date->diffInYears(now()));
    }

    /** Geräte, deren Support innerhalb des Warnfensters ausläuft oder abgelaufen ist. */
    public function scopeSupportExpiring(Builder $query, ?int $days = null): Builder
    {
        $days ??= (int) config('assetmanagement.support_warning_days', 90);

        return $query->whereNotNull('warranty_until')
            ->where('warranty_until', '<=', now()->addDays($days));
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

        $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $term).'%';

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
