<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Verpacktes Master-Key-Material eines Benutzers für die clientseitige
 * Produkt-Key-Verschlüsselung. Bewusst eigene Tabelle (nicht in `users`
 * eingebaut), damit der Kern schlank bleibt und dieses sicherheitskritische
 * Material klar abgegrenzt liegt.
 *
 * Enthält NIE Klartext: `wrapped_master_key` ist der mit einem aus dem
 * Passwort abgeleiteten Schlüssel verschlüsselte Master Key. Ent-/Verpacken
 * geschieht ausschließlich im Browser (public/js/crypto.js).
 */
class UserCryptoKey extends Model
{
    protected $fillable = [
        'user_id',
        'wrapped_master_key',
        'kdf_salt',
        'kdf_iterations',
        'kdf_algo',
        'scheme_version',
    ];

    /** Regeln für das vom Browser gelieferte Schlüsselmaterial; $presence ist required oder nullable. */
    public static function rules(string $presence = 'required'): array
    {
        return [
            'wrapped_master_key' => [$presence, 'string', 'max:2000'],
            'kdf_salt' => [$presence, 'string', 'max:255'],
            'kdf_iterations' => [$presence, 'integer', 'min:100000', 'max:5000000'],
            'kdf_algo' => [$presence, 'string', 'max:32'],
            'scheme_version' => [$presence, 'integer', 'min:1', 'max:255'],
        ];
    }

    protected function casts(): array
    {
        return [
            'kdf_iterations' => 'integer',
            'scheme_version' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Für den Browser aufbereitete Hülle (ohne Server-Geheimnisse). */
    public function toClientPayload(): array
    {
        return [
            'wrapped_master_key' => $this->wrapped_master_key,
            'kdf_salt' => $this->kdf_salt,
            'kdf_iterations' => $this->kdf_iterations,
            'kdf_algo' => $this->kdf_algo,
            'scheme_version' => $this->scheme_version,
        ];
    }
}
