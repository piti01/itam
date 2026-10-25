<?php

namespace Database\Seeders;

use App\Models\User;
use App\Support\Tenancy\TenantManager;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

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

        User::updateOrCreate(
            ['email' => $email],
            [
                'name' => config('assetmanagement.admin.name'),
                'password' => Hash::make($password ?: 'admin12345'),
                'role' => User::ROLE_ADMIN,
                'tenant_id' => null,
            ]
        );

        $this->command?->info('Administrator angelegt: '.$email);

        if (! $password) {
            $this->command?->warn(
                'ACHTUNG: Es wurde das Standardpasswort vergeben. '
                .'Vor dem Produktivbetrieb ADMIN_PASSWORD in der .env setzen '
                .'und den Seeder erneut ausführen – oder das Passwort sofort '
                .'nach dem ersten Login ändern.'
            );
        }
    }
}
