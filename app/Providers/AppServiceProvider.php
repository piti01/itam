<?php

namespace App\Providers;

use App\Support\AssetIntegrity;
use App\Support\Csp;
use App\Support\Tenancy\TenantManager;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Mandanten-Kontext als Singleton (eine Instanz pro Anfrage).
        $this->app->singleton(TenantManager::class);

        // Träger der pro Request einmaligen CSP-Nonce (Views + Header teilen sie).
        $this->app->singleton(Csp::class);
    }

    public function boot(): void
    {
        // Hinter HTTPS-Proxys / Load-Balancern korrekte URLs erzeugen.
        if (str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

        // Schlichte, eigene Pagination ohne Tailwind/Bootstrap-Abhängigkeit.
        Paginator::defaultView('partials.pagination');
        Paginator::defaultSimpleView('partials.pagination');

        // Globale View-Daten (Firmenname, Navigation der Module).
        View::share('companyName', config('assetmanagement.company_name'));

        // @integrity('js/crypto.js') => integrity="sha384-…" (Subresource Integrity).
        Blade::directive('integrity', function ($expression) {
            return "<?php echo \App\Support\AssetIntegrity::attribute($expression); ?>";
        });

        // @cspNonce => nonce="…" für inline <script>-Blöcke, passend zum
        // Content-Security-Policy-Header (script-src ohne 'unsafe-inline').
        Blade::directive('cspNonce', function () {
            return "<?php echo 'nonce=\"'.e(app(\App\Support\Csp::class)->nonce()).'\"'; ?>";
        });
    }
}
