<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Gemeinsamkeiten von Geräten und virtuellen Assets: öffentliche UUID,
 * Inventar-Nummer und Support-Ende. Das Modell legt mit TAG_CONFIG seinen
 * Abschnitt in config/assetmanagement.php und mit END_COLUMN die Spalte des
 * Support-Endes fest.
 */
trait InventoryItem
{
    public static function bootInventoryItem(): void
    {
        static::creating(function (self $item) {
            $item->public_id = $item->public_id ?: (string) Str::uuid();
        });

        // Die Inventar-Nummer entsteht aus der ID, steht also erst danach fest.
        static::created(function (self $item) {
            if (empty($item->asset_tag)) {
                $item->asset_tag = $item->generateAssetTag();
                $item->saveQuietly();
            }
        });
    }

    /** Präfix des Mandanten plus ID. Ist die Nummer schon von Hand vergeben, folgt „-2", „-3" … */
    protected function generateAssetTag(): string
    {
        $config = config('assetmanagement.'.self::TAG_CONFIG);
        $prefix = $this->tenant?->asset_tag_prefix ?: $config['prefix'];
        $base = $prefix.'-'.str_pad((string) $this->id, $config['pad'], '0', STR_PAD_LEFT);

        // Ohne Mandantenfilter: Die Nummer ist in der ganzen Tabelle eindeutig.
        for ($tag = $base, $i = 2; static::withoutGlobalScopes()->where('asset_tag', $tag)->exists(); $i++) {
            $tag = "$base-$i";
        }

        return $tag;
    }

    /** Routenbindung über die öffentliche UUID, nicht über die numerische ID. */
    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    /** Support-/Garantieende bzw. Ablaufdatum. */
    public function supportEndsOn(): ?Carbon
    {
        return $this->{self::END_COLUMN};
    }

    /** unknown | expired | soon | active */
    public function supportState(): string
    {
        $end = $this->supportEndsOn();

        return match (true) {
            $end === null => 'unknown',
            $end->isPast() => 'expired',
            $end->lessThanOrEqualTo(self::supportWarningLimit()) => 'soon',
            default => 'active',
        };
    }

    /** Support läuft im Warnfenster aus oder ist bereits abgelaufen. */
    public function scopeSupportExpiring(Builder $query): Builder
    {
        return $query->where(self::END_COLUMN, '<=', self::supportWarningLimit());
    }

    private static function supportWarningLimit(): Carbon
    {
        return now()->addDays((int) config('assetmanagement.support_warning_days'));
    }
}
