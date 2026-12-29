<?php

namespace App\Models;

use App\Models\Concerns\InventoryItem;
use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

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
    use BelongsToTenant, HasFactory, InventoryItem;

    protected const TAG_CONFIG = 'virtual_asset_tag';

    protected const END_COLUMN = 'expires_on';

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

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);

        if ($term === '') {
            return $query;
        }

        $like = '%'.addcslashes($term, '\\\\%_').'%';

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
