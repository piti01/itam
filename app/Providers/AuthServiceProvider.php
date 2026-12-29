<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

/** Rechte ohne eigenes Modell. Policies findet Laravel über den Namen (App\Policies\<Modell>Policy). */
class AuthServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // Etikettenbereich hängt am Einzelrecht, nicht an einem Modell.
        Gate::define('print-labels', fn (User $user) => $user->mayPrintLabels());

        // Stammdaten (Kategorien, Standorte, Vorlagen): Admin + Mandanten-Admin.
        Gate::define('manage-master-data', fn (User $user) => $user->isAdmin() || $user->isTenantAdmin());

        // Geräte anlegen/bearbeiten (inkl. Duplizieren): Admin, Mandanten-Admin
        // oder Benutzer mit dem Einzelrecht „Geräte verwalten". Die Policies
        // prüfen zusätzlich die Mandantenzugehörigkeit je Gerät.
        Gate::define('manage-assets', fn (User $user) => $user->mayManageAssets());

        // Supporthistorie pflegen: Admin, Mandanten-Admin oder Einzelrecht.
        Gate::define('manage-support', fn (User $user) => $user->mayManageSupport());

        /*
         * Rechtstexte (Impressum, Datenschutz) gelten für die gesamte
         * Installation, nicht je Mandant – daher ausschließlich global.
         * Die öffentliche Anzeige läuft ohne Prüfung, nur die Pflege hängt
         * an diesem Recht.
         */
        Gate::define('manage-legal-pages', fn (User $user) => $user->isAdmin());

        // Systemstatus (Scheduler-Herzschlag, Wartungsläufe): rein administrativ.
        Gate::define('view-system-status', fn (User $user) => $user->isAdmin());

        // Admin darf grundsätzlich alles – überschreibt jede Einzelprüfung.
        Gate::before(fn (User $user, string $ability) => $user->isAdmin() ? true : null);
    }
}
