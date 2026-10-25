<?php

namespace App\Models;

use App\Support\Tenancy\BelongsToTenantOrGlobal;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Gemeinsame Vorlage für das Autofill beim Anlegen – für Hardware wie für
 * virtuelle Assets. Aus den früher getrennten `device_templates` und
 * `virtual_asset_templates` zu einer Tabelle verschmolzen.
 *
 *  - type = hardware:            füllt Hersteller/Modell
 *  - type = software/cloud/virtual: füllt Hersteller (Publisher)/Version
 */
class AssetTemplate extends Model
{
    use BelongsToTenantOrGlobal, HasFactory;

    /**
     * Virtuelle Typen – direkt aus config virtual_asset_types abgeleitet, damit
     * ein neuer Typ (z. B. „instance") ohne Codeänderung überall mitgezählt wird.
     *
     * @return list<string>
     */
    public static function virtualTypes(): array
    {
        return array_keys((array) config('assetmanagement.virtual_asset_types'));
    }

    protected $fillable = [
        'tenant_id',
        'category_id',
        'type',
        'name',
        'manufacturer',
        'model',
        'publisher',
        'version',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function isHardware(): bool
    {
        return $this->type === 'hardware';
    }

    public function typeLabel(): string
    {
        return self::labelForType($this->type);
    }

    /**
     * Beschriftung zu einem Typschlüssel – auch ohne Model-Instanz nutzbar
     * (z. B. für die Optionen der Typ-Auswahl in den Vorlagen-Views).
     */
    public static function labelForType(string $type): string
    {
        return $type === 'hardware'
            ? __('catalog.type_hardware')
            : __("virtual.type_{$type}");
    }

    /** „hardware" oder „virtual" – grenzt auf die passende Gruppe ein. */
    public function scopeOfKind(Builder $query, ?string $kind): Builder
    {
        if ($kind === 'hardware') {
            return $query->where('type', 'hardware');
        }

        if ($kind === 'virtual') {
            return $query->whereIn('type', self::virtualTypes());
        }

        return $query;
    }

    /**
     * Freitextsuche für die Autovervollständigung. Mehrere Wörter werden
     * UND-verknüpft – sucht über Hardware- wie virtuelle Felder.
     */
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $words = preg_split('/\s+/u', trim((string) $term), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        foreach ($words as $word) {
            $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $word).'%';

            $query->where(function (Builder $q) use ($like) {
                $q->where('name', 'like', $like)
                    ->orWhere('manufacturer', 'like', $like)
                    ->orWhere('model', 'like', $like)
                    ->orWhere('publisher', 'like', $like)
                    ->orWhere('version', 'like', $like);
            });
        }

        return $query;
    }
}
