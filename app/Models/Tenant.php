<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * Mandant = Kunde. Bündelt dessen Benutzer und Geräte.
 * Wird ausschließlich vom Admin verwaltet (keine Mandantenfilterung am Modell selbst).
 */
class Tenant extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'owner_type',
        'asset_tag_prefix',
        'logo_path',
        'slug',
        'contact_name',
        'contact_email',
        'phone',
        'notes',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Tenant $tenant) {
            if (empty($tenant->slug)) {
                $tenant->slug = static::uniqueSlug($tenant->name);
            }

            if (empty($tenant->asset_tag_prefix)) {
                $tenant->asset_tag_prefix = static::generateUniquePrefix();
            }
        });
    }

    /**
     * Zufälliges, eindeutiges Präfix für die Inventarnummern eines Mandanten.
     *
     * Bewusst ohne Ableitung vom Namen: Mandanten sollen sich am Etikett nicht
     * gegenseitig zuordnen lassen, und eine Namensänderung darf bestehende
     * Inventarnummern nicht entwerten. Ohne Vokale, damit keine lesbaren
     * (womöglich unglücklichen) Wörter entstehen.
     */
    public static function generateUniquePrefix(int $length = 4): string
    {
        $alphabet = 'BCDFGHJKLMNPQRSTVWXYZ23456789';

        do {
            $prefix = '';
            for ($i = 0; $i < $length; $i++) {
                $prefix .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
        } while (static::where('asset_tag_prefix', $prefix)->exists());

        return $prefix;
    }

    protected static function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'kunde';
        $slug = $base;
        $i = 2;

        while (static::where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }

    /** Mandanten, die dieser Benutzer in Formularen wählen darf: Admins alle, sonst nur der eigene. */
    public function scopeSelectableBy(Builder $query, User $user): Builder
    {
        return $user->isAdmin() ? $query : $query->whereKey($user->tenant_id);
    }

    /** Öffentliche URL des Mandantenlogos, sofern eines hinterlegt ist. */
    public function logoUrl(): ?string
    {
        return $this->logo_path
            ? \Illuminate\Support\Facades\Storage::disk('public')->url($this->logo_path)
            : null;
    }

    /** Ist der Kunde eine Firma (sonst Privatperson/Einzelunternehmer)? */
    public function isCompany(): bool
    {
        return ($this->owner_type ?? 'company') === 'company';
    }

    /** Eigentums-Präfix fürs Etikett: „Eigentum der" (Firma) bzw. „Eigentum von" (Privat). */
    public function ownershipPrefix(): string
    {
        return __($this->isCompany() ? 'label.ownership_company' : 'label.ownership_private');
    }

    /**
     * Vollständige Eigentums-Zeile fürs Inventaretikett.
     * Firma → „Eigentum der <Firmenname>", sonst → „Eigentum von <Name>".
     */
    public function ownershipLabel(): string
    {
        return $this->ownershipPrefix().' '.$this->name;
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function assets(): HasMany
    {
        return $this->hasMany(Asset::class);
    }
}
