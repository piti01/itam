<?php

namespace App\Providers;

use App\Models\Asset;
use App\Models\AssetTemplate;
use App\Models\Category;
use App\Models\Location;
use App\Models\SupportEvent;
use App\Models\Tenant;
use App\Models\User;
use App\Models\VirtualAsset;
use App\Models\WarrantyType;
use App\Policies\AssetPolicy;
use App\Policies\AssetTemplatePolicy;
use App\Policies\CategoryPolicy;
use App\Policies\LocationPolicy;
use App\Policies\SupportEventPolicy;
use App\Policies\TenantPolicy;
use App\Policies\UserPolicy;
use App\Policies\VirtualAssetPolicy;
use App\Policies\WarrantyTypePolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AuthServiceProvider extends ServiceProvider
{
    /** @var array<class-string, class-string> */
    protected array $policies = [
        Asset::class => AssetPolicy::class,
        AssetTemplate::class => AssetTemplatePolicy::class,
        Category::class => CategoryPolicy::class,
        Location::class => LocationPolicy::class,
        SupportEvent::class => SupportEventPolicy::class,
        Tenant::class => TenantPolicy::class,
        User::class => UserPolicy::class,
        VirtualAsset::class => VirtualAssetPolicy::class,
        WarrantyType::class => WarrantyTypePolicy::class,
    ];

    public function boot(): void
    {
        foreach ($this->policies as $model => $policy) {
            Gate::policy($model, $policy);
        }

        // Etikettenbereich hängt am Einzelrecht, nicht an einem Modell.
        Gate::define('print-labels', fn (User $user) => $user->mayPrintLabels());

        // Stammdaten (Kategorien, Standorte, Vorlagen): Admin + Mandanten-Admin.
        Gate::define('manage-master-data', fn (User $user) => $user->isAdmin() || $user->isTenantAdmin());

        // Geräte anlegen/bearbeiten (inkl. Duplizieren): Admin, Mandanten-Admin
        // oder Benutzer mit dem Einzelrecht „Geräte verwalten". Die Policies
        // prüfen zusätzlich die Mandantenzugehörigkeit je Gerät.
        Gate::define('manage-assets', fn (User $user) => $user->mayManageAssets());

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
