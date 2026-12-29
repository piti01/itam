<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Facades\Hash;

class User extends Authenticatable
{
    use HasFactory;

    public const ROLE_ADMIN = 'admin';

    /** Darf für den eigenen Mandanten alles – aber nur für diesen. */
    public const ROLE_TENANT_ADMIN = 'tenant_admin';

    public const ROLE_CUSTOMER = 'customer';

    /** Einzelrechte (Spalte => Beschriftung) für das Benutzerformular. */
    public const PERMISSIONS = [
        'may_print_labels' => 'user.perm_labels',
        'may_manage_assets' => 'user.perm_assets',
        'may_manage_support' => 'user.perm_support',
    ];

    /**
     * Anforderungen an ein Passwort – an einer Stelle definiert, damit sie
     * für die Selbstbedienung und für vom Administrator vergebene Passwörter
     * gleichermaßen gelten.
     */
    public static function passwordRules(bool $required = true): array
    {
        return [
            $required ? 'required' : 'nullable',
            'confirmed',
            \Illuminate\Validation\Rules\Password::min(12)
                ->mixedCase()
                ->numbers()
                ->symbols(),
        ];
    }

    /** Unterstützte Auflösungen des Etikettendruckers (dpi => Beschriftung). */
    public const LABEL_DPI_OPTIONS = [
        203 => '203 dpi (8 Punkte/mm)',
        300 => '300 dpi (12 Punkte/mm)',
    ];

    protected $fillable = [
        'tenant_id',
        'name',
        'email',
        'password',
        'role',
        'label_dpi',
        'label_format',
        'default_asset_status',
        'locale',
        'may_print_labels',
        'may_manage_assets',
        'may_manage_support',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'may_print_labels' => 'boolean',
            'may_manage_assets' => 'boolean',
            'may_manage_support' => 'boolean',
        ];
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    /**
     * Verpacktes Master-Key-Material für die clientseitige Produkt-Key-
     * Verschlüsselung. Wird erst angelegt, sobald der Benutzer zum ersten Mal
     * einen Produkt-Key speichert.
     */
    public function cryptoKey(): HasOne
    {
        return $this->hasOne(UserCryptoKey::class);
    }

    /**
     * Passwort setzen, ohne das alte zu kennen (Administrator, Seeder).
     *
     * Der verpackte Master Key lässt sich mit dem neuen Passwort nicht öffnen
     * und wird deshalb verworfen. Bliebe er liegen, könnte der Benutzer weder
     * neue Produkt-Keys speichern noch sein Passwort je wieder selbst ändern.
     * Ist es dasselbe Passwort wie zuvor, bleibt der Schlüssel erhalten.
     */
    public function resetPassword(string $password): void
    {
        $unchanged = $this->exists && Hash::check($password, $this->password);

        $this->password = $password;
        $this->save();

        if (! $unchanged) {
            $this->cryptoKey()->delete();
        }
    }

    /** Gehört zu einem deaktivierten Mandanten und darf daher nicht hinein. */
    public function isLockedOut(): bool
    {
        return $this->tenant?->is_active === false;
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    /** Administrator eines einzelnen Mandanten (Vollzugriff nur dort). */
    public function isTenantAdmin(): bool
    {
        return $this->role === self::ROLE_TENANT_ADMIN;
    }

    /** Darf für den übergebenen Mandanten alles – global oder als Mandanten-Admin. */
    public function rulesTenant(?int $tenantId): bool
    {
        if ($this->isAdmin()) {
            return true;
        }

        return $this->isTenantAdmin()
            && $tenantId !== null
            && $this->tenant_id === $tenantId;
    }

    public function mayPrintLabels(): bool
    {
        return $this->isAdmin() || $this->isTenantAdmin() || $this->may_print_labels;
    }

    public function mayManageAssets(): bool
    {
        return $this->isAdmin() || $this->isTenantAdmin() || $this->may_manage_assets;
    }

    public function mayManageSupport(): bool
    {
        return $this->isAdmin() || $this->isTenantAdmin() || $this->may_manage_support;
    }

    public function roleLabel(): string
    {
        return match ($this->role) {
            self::ROLE_ADMIN => __('user.role_admin'),
            self::ROLE_TENANT_ADMIN => __('user.role_tenant_admin'),
            default => __('user.role_customer'),
        };
    }

    /**
     * Auflösung des Etikettendruckers dieses Benutzers.
     * Fällt auf den Systemstandard zurück, solange nichts gewählt wurde.
     */
    public function labelDpi(): int
    {
        $dpi = (int) $this->label_dpi;

        return isset(self::LABEL_DPI_OPTIONS[$dpi])
            ? $dpi
            : (int) config('assetmanagement.label_dpi', 203);
    }

    /**
     * Persönliches Standard-Etikettenformat dieses Benutzers.
     * Fällt auf den Systemstandard zurück, solange nichts gewählt wurde.
     */
    public function labelFormat(): string
    {
        $formats = config('assetmanagement.label_formats', []);

        return isset($formats[$this->label_format])
            ? $this->label_format
            : (string) config('assetmanagement.default_label_format');
    }

    /**
     * Persönlicher Standard-Status für neu angelegte Geräte.
     * Fällt auf den Systemstandard zurück, solange nichts gewählt wurde.
     */
    public function defaultAssetStatus(): string
    {
        $statuses = config('assetmanagement.statuses', []);

        return isset($statuses[$this->default_asset_status])
            ? $this->default_asset_status
            : (string) config('assetmanagement.default_status', 'in_use');
    }
}
