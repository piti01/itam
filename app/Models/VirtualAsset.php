<?php

namespace App\Models;

use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Str;

/**
 * Virtuelles Asset – Software-, Cloud- oder sonstiges nicht greifbares
 * Inventarobjekt. Bewusst getrennt von {@see Asset} (Hardware), aber nach
 * demselben Muster: mandantenfähig, mit öffentlicher UUID und optionaler
 * Inventar-Nummer.
 *
 *  - type:       software | cloud | virtual (siehe config virtual_asset_types)
 *  - expires_on: EOL-Datum (Software) bzw. Vertrags-/Verlängerungsende (Cloud);
 *                Bemessungsgrundlage der Auslauf-Übersicht.
 */
class VirtualAsset extends Model
{
    use BelongsToTenant, HasFactory;

    protected $fillable = [
        'tenant_id',
        'category_id',
        'type',
        'asset_tag',
        'public_id',
        'name',
        'publisher',
        'version',
        'status',
        'assigned_to',
        'product_key_cipher',
        'product_key_owner_id',
        'license_type',
        'seats',
        'provider',
        'account_ref',
        'recurring_cost',
        'billing_cycle',
        'host_ref',
        'hostname',
        'ip_address',
        'os',
        'vcpu',
        'ram_gb',
        'disk_gb',
        'purchase_date',
        'expires_on',
        'purchase_price',
        'notes',
    ];

    /**
     * Das Produkt-Key-Chiffrat darf nicht versehentlich in JSON/Logs landen.
     * Es ist zwar unlesbar ohne den passenden Master Key, gehört aber trotzdem
     * nicht in beiläufige Ausgaben.
     */
    protected $hidden = [
        'product_key_cipher',
    ];

    protected function casts(): array
    {
        return [
            'purchase_date' => 'date',
            'expires_on' => 'date',
            'purchase_price' => 'decimal:2',
            'recurring_cost' => 'decimal:2',
            'seats' => 'integer',
            'vcpu' => 'integer',
            'ram_gb' => 'integer',
            'disk_gb' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (VirtualAsset $asset) {
            if (empty($asset->public_id)) {
                $asset->public_id = (string) Str::uuid();
            }
        });

        // Inventar-Nummer aus der ID ableiten, sofern nicht manuell vergeben.
        static::created(function (VirtualAsset $asset) {
            if (empty($asset->asset_tag)) {
                $asset->asset_tag = $asset->generateAssetTag();
                $asset->saveQuietly();
            }
        });

        // Erreichtes EOL/Ablaufdatum setzt den Status automatisch auf „ausgelaufen".
        static::saving(function (VirtualAsset $asset) {
            $asset->applyEolStatus();
        });
    }

    /**
     * Bewusst gesetzte End-/Sonderzustände, die ein erreichtes EOL NICHT
     * überschreibt: „Ausgemustert" ist eine gezielte Stilllegung und darf nicht
     * zu „Ausgelaufen" heruntergestuft werden.
     */
    protected const EOL_PROTECTED_STATUSES = ['retired'];

    public function generateAssetTag(): string
    {
        // Gleiches Inventar-Präfix wie die Hardware des Mandanten (z. B. MUS-…);
        // nur ohne eigenen Mandanten fällt es auf den Konfigurationswert zurück.
        $prefix = $this->tenant?->asset_tag_prefix
            ?: config('assetmanagement.virtual_asset_tag.prefix', 'VA');
        $pad = (int) config('assetmanagement.virtual_asset_tag.pad', 6);

        return sprintf('%s-%s', $prefix, str_pad((string) $this->id, $pad, '0', STR_PAD_LEFT));
    }

    /** Routenbindung über die öffentliche UUID, nicht über die numerische ID. */
    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /** Verknüpfte Hardware-Geräte (n:m). */
    public function assets(): BelongsToMany
    {
        return $this->belongsToMany(Asset::class, 'asset_virtual_asset')->withTimestamps();
    }

    /** Benutzer, mit dessen Master Key der Produkt-Key verschlüsselt wurde. */
    public function productKeyOwner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'product_key_owner_id');
    }

    public function hasProductKey(): bool
    {
        return ! empty($this->product_key_cipher);
    }

    /**
     * Nur der Erfasser kann den Produkt-Key wieder entschlüsseln (er wurde mit
     * dessen Master Key verpackt). Andere sehen lediglich, dass ein Key
     * hinterlegt ist.
     */
    public function productKeyReadableBy(?User $user): bool
    {
        return $user !== null
            && $this->hasProductKey()
            && $this->product_key_owner_id === $user->id;
    }

    /* ----------------------------------------------------------------------
     |  Typ
     * ------------------------------------------------------------------- */

    public function typeLabel(): string
    {
        return __("virtual.type_{$this->type}");
    }

    public function typeBadge(): string
    {
        return config("assetmanagement.virtual_asset_types.{$this->type}.badge", 'badge-gray');
    }

    /** Für den gewählten Typ konfigurierte Zusatzfelder. */
    public function typeFields(): array
    {
        return (array) config("assetmanagement.virtual_asset_types.{$this->type}.fields", []);
    }

    public function hasField(string $field): bool
    {
        return in_array($field, $this->typeFields(), true);
    }

    /* ----------------------------------------------------------------------
     |  Status & Ablauf/Support
     * ------------------------------------------------------------------- */

    public function statusLabel(): string
    {
        return __("status.{$this->status}");
    }

    public function statusBadge(): string
    {
        return config("assetmanagement.virtual_statuses.{$this->status}.badge", 'badge-gray');
    }

    /** Ablauf-/Supportende – für Software das EOL-, für Cloud das Vertragsende. */
    public function supportEndsOn(): ?\Illuminate\Support\Carbon
    {
        return $this->expires_on;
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

    /**
     * Setzt den Status auf „ausgelaufen", sobald das EOL-/Ablaufdatum erreicht
     * ist – gemessen an derselben Schwelle wie {@see supportState()}.
     *
     * Bewusst eine Einbahnstraße: Ein späteres Verlängern von expires_on
     * reaktiviert den Status NICHT automatisch (der frühere Wert – aktiv,
     * reserviert – ist nicht mehr bekannt); das bleibt eine manuelle Entscheidung.
     * Endzustände wie „Ausgemustert" bleiben unangetastet
     * ({@see EOL_PROTECTED_STATUSES}).
     */
    public function applyEolStatus(): void
    {
        if ($this->supportState() === 'expired'
            && $this->status !== 'expired'
            && ! in_array($this->status, self::EOL_PROTECTED_STATUSES, true)) {
            $this->status = 'expired';
        }
    }

    /** Virtuelle Assets, deren Ablauf im Warnfenster liegt oder überschritten ist. */
    public function scopeSupportExpiring(Builder $query, ?int $days = null): Builder
    {
        $days ??= (int) config('assetmanagement.support_warning_days', 90);

        return $query->whereNotNull('expires_on')
            ->where('expires_on', '<=', now()->addDays($days));
    }

    public function scopeOfType(Builder $query, ?string $type): Builder
    {
        if ($type === null || $type === '') {
            return $query;
        }

        return $query->where('type', $type);
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);

        if ($term === '') {
            return $query;
        }

        $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $term).'%';

        return $query->where(function (Builder $q) use ($like) {
            // Produkt-Key bewusst NICHT durchsuchbar: er liegt nur verschlüsselt
            // vor und geheime Werte gehören nicht in eine Freitextsuche.
            $q->where('name', 'like', $like)
                ->orWhere('asset_tag', 'like', $like)
                ->orWhere('publisher', 'like', $like)
                ->orWhere('provider', 'like', $like)
                ->orWhere('assigned_to', 'like', $like);
        });
    }
}
