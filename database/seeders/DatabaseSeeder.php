<?php

namespace Database\Seeders;

use App\Models\User;
use App\Support\Tenancy\TenantManager;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Legt ausschließlich den Administrator-Zugang an.
 *
 * Bewusst ohne Demodaten: Ein Seeder, der Beispiel-Mandanten und
 * Beispiel-Benutzer mit bekannten Passwörtern erzeugt, ist in einer
 * Produktivinstallation eine offene Tür. Mandanten, Benutzer und Geräte
 * werden über die Oberfläche angelegt.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Während des Seedings uneingeschränkt arbeiten (kein Mandantenfilter).
        app(TenantManager::class)->setUnrestricted(true);

        // ---- Administrator (Vollzugriff) ----
        $email = config('assetmanagement.admin.email');
        $password = config('assetmanagement.admin.password');

        $user = User::firstOrNew(['email' => $email]);

        // Ohne ADMIN_PASSWORD bekommt ein neues Konto ein Zufallspasswort, ein
        // bestehendes behält seines. Ein Standardpasswort gibt es nicht.
        $generated = ! $password && ! $user->exists ? Str::password(20) : null;

        $user->fill([
            'name' => config('assetmanagement.admin.name'),
            'role' => User::ROLE_ADMIN,
            'tenant_id' => null,
        ]);

        if ($password || $generated) {
            $user->resetPassword($password ?: $generated);
        } else {
            $user->save();
        }

        $this->command?->info('Administrator angelegt: '.$email);

        if ($generated) {
            $this->command?->warn('Erzeugtes Passwort (wird nur jetzt angezeigt): '.$generated);
        }
    }
}
