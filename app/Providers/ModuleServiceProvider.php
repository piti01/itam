<?php

namespace App\Providers;

use App\Support\Modules\ModuleProvider;
use Illuminate\Support\ServiceProvider;

/**
 * Lädt alle in config/assetmanagement.php aktivierten Module/Plugins.
 *
 * Der Kern bleibt schlank: Funktionsbereiche (Assets, Administration, …)
 * werden als eigenständige Module registriert. Ein Modul deaktiviert man,
 * indem man es aus der Konfiguration entfernt – ohne den Kern anzufassen.
 */
class ModuleServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        foreach ($this->moduleProviders() as $provider) {
            $this->app->register($provider);
        }
    }

    public function boot(): void
    {
        /*
         * Bewusst ein View-Composer statt view()->share(): boot() läuft, bevor
         * die Middleware die Anzeigesprache gesetzt hat. Würde die Navigation
         * hier eingesammelt, stünden ihre Beschriftungen für die gesamte
         * Anfrage in der Standardsprache fest. Der Composer läuft dagegen erst
         * beim Rendern – da ist die Sprache bekannt.
         */
        view()->composer('partials.nav', function ($view) {
            $groups = [];
            $anon = 0;

            foreach ($this->moduleProviders() as $providerClass) {
                $instance = $this->app->getProvider($providerClass);

                if (! $instance instanceof ModuleProvider) {
                    continue;
                }

                $nav = $instance->navigation();

                // Ein Modul darf eine einzelne Gruppe oder eine Liste von
                // Gruppen liefern.
                $groupList = array_key_exists('items', $nav) ? [$nav] : $nav;

                foreach ($groupList as $group) {
                    if (empty($group['items'])) {
                        continue;
                    }

                    // Gleichnamige Gruppen verschiedener Module (z. B.
                    // „Verwaltung") zusammenführen.
                    $key = $group['group'] ?? ('__'.$anon++);

                    if (! isset($groups[$key])) {
                        $groups[$key] = [
                            'group' => $group['group'] ?? null,
                            'order' => $group['order'] ?? 100,
                            'items' => [],
                        ];
                    }

                    $groups[$key]['order'] = min($groups[$key]['order'], $group['order'] ?? 100);
                    $groups[$key]['items'] = array_merge($groups[$key]['items'], $group['items']);
                }
            }

            uasort($groups, fn ($a, $b) => $a['order'] <=> $b['order']);

            $view->with('moduleNavigation', array_values($groups));
        });
    }

    /** @return array<int, class-string> */
    protected function moduleProviders(): array
    {
        return (array) config('assetmanagement.modules', []);
    }
}
