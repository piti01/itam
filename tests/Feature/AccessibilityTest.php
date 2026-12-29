<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\AssetTemplate;
use App\Models\Category;
use App\Models\LegalPage;
use App\Models\Location;
use App\Models\SupportEvent;
use App\Models\Tenant;
use App\Models\User;
use App\Models\VirtualAsset;
use App\Models\WarrantyType;
use Dom\Element;
use Dom\HTMLDocument;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Barrierefreiheit nach BITV 2.0 (EN 301 549, WCAG 2.1 Stufe A und AA).
 *
 * Geprüft wird, was sich am ausgelieferten HTML und CSS feststellen lässt. Das
 * ersetzt die Prüfung von Hand nicht (siehe interface.md, „BITV 2.0").
 */
class AccessibilityTest extends TestCase
{
    use RefreshDatabase;

    /** GET-Routen ohne eigene HTML-Seite: Weiterleitung, JSON und Druckdatei. */
    private const NOT_A_PAGE = ['assets.scan', 'crypto.key.show', 'templates.suggest', 'labels.zpl'];

    public function test_all_pages_are_free_of_known_barriers(): void
    {
        $pages = $this->pages();
        $barriers = [];

        foreach (['login', 'login.tenant', 'legal.show'] as $name) {
            $barriers += $this->check($name, $pages[$name]);
        }

        $this->actingAs($this->admin());
        foreach (array_diff_key($pages, array_flip(['login', 'login.tenant', 'legal.show'])) as $name => $url) {
            $barriers += $this->check($name, $url);
        }
        $barriers += $this->check('404', '/gibt-es-nicht', 404);

        // Nach einer abgewiesenen Eingabe erscheinen Fehlertexte im Formular.
        $this->from($pages['assets.create'])->post(route('assets.store'), [])->assertRedirect($pages['assets.create']);
        $barriers += $this->check('Fehlermeldung', $pages['assets.create']);

        $this->assertSame([], $barriers);
    }

    public function test_every_page_is_covered(): void
    {
        $routes = collect(Route::getRoutes()->getRoutes())
            ->filter(fn ($route) => in_array('GET', $route->methods(), true))
            ->map(fn ($route) => $route->getName() ?? $route->uri());

        $this->assertSame([], $routes->diff(array_keys($this->pages()))->diff(self::NOT_A_PAGE)->values()->all(),
            'Neue Seiten in pages() aufnehmen, damit sie auf Barrieren geprüft werden.');
    }

    public function test_colors_have_enough_contrast(): void
    {
        $css = file_get_contents(public_path('css/app.css'));
        preg_match_all('/--([\w-]+):\s*(#[0-9a-f]{6});/i', $css, $match);
        $color = array_combine($match[1], $match[2]);

        // Text braucht 4,5:1, Feldränder und Fokusrahmen 3:1 (WCAG 1.4.3 und 1.4.11).
        $pairs = [
            [4.5, ['ink', 'ink-2', 'ink-3', 'ink-4', 'accent-dark', 'danger'], ['paper', 'bg', 'accent-tint']],
            [4.5, ['paper'], ['accent', 'accent-dark', 'danger']],
            [4.5, ['side-ink', 'side-group'], ['side']],
            [4.5, ['danger'], ['danger-bg']],
            [4.5, ['warn'], ['warn-bg']],
            [4.5, ['info'], ['info-bg']],
            [4.5, ['ink-2'], ['gray-bg']],
            [3.0, ['line-field'], ['paper']],
            [3.0, ['accent'], ['paper', 'bg']],
            [3.0, ['side-accent'], ['side']],
        ];

        foreach ($pairs as [$minimum, $foregrounds, $backgrounds]) {
            foreach ($foregrounds as $front) {
                foreach ($backgrounds as $back) {
                    $this->assertArrayHasKey($front, $color);
                    $this->assertArrayHasKey($back, $color);
                    $this->assertGreaterThanOrEqual($minimum, $this->contrast($color[$front], $color[$back]), "--$front auf --$back");
                }
            }
        }
    }

    public function test_the_check_finds_barriers(): void
    {
        $found = implode(' ', $this->barriers('<!DOCTYPE html><html><head><title></title></head><body>
            <h3>Titel</h3><input type="text" placeholder="Name"><button></button><img src="x.png">
            <table><tr><th></th></tr><tr data-href="/1"><td>Zeile</td></tr></table>
            <form><select data-autosubmit aria-label="Filter"></select></form></body></html>'));

        foreach (['lang', 'title', 'main', 'h1', 'input', 'button', 'img', 'th', 'data-href', 'autosubmit'] as $part) {
            $this->assertStringContainsString($part, $found);
        }
    }

    /** @return array<string, string> Routenname => Adresse */
    private function pages(): array
    {
        $tenant = Tenant::factory()->create();
        $category = Category::create(['name' => 'Notebook', 'type' => 'both', 'tenant_id' => null]);
        $location = Location::create(['name' => 'Zentrale', 'tenant_id' => null]);
        $warranty = WarrantyType::create(['name' => 'Standard', 'validity_months' => 24, 'tenant_id' => null]);
        $template = AssetTemplate::create(['name' => 'Muster', 'type' => 'hardware', 'tenant_id' => null]);
        $user = User::factory()->create(['tenant_id' => $tenant->id]);
        $asset = Asset::factory()->create(['tenant_id' => $tenant->id, 'status' => 'in_use']);
        $virtual = VirtualAsset::create(['tenant_id' => $tenant->id, 'type' => 'software', 'name' => 'Office', 'status' => 'active']);
        $virtual->assets()->attach($asset->id);
        SupportEvent::create(['tenant_id' => $tenant->id, 'asset_id' => $asset->id, 'occurred_on' => now(), 'type' => 'repair', 'title' => 'Akku', 'created_by' => $user->id]);
        $legal = LegalPage::firstOrFail();

        $pages = ['legal.show' => 'impressum', 'login.tenant' => $tenant, 'legal.edit' => $legal,
            'tenants.show' => $tenant, 'tenants.edit' => $tenant, 'users.edit' => $user,
            'categories.edit' => $category, 'locations.edit' => $location, 'warranty-types.edit' => $warranty,
            'templates.edit' => $template, 'assets.show' => $asset, 'assets.edit' => $asset, 'labels.single' => $asset,
            'virtual-assets.show' => $virtual, 'virtual-assets.edit' => $virtual,
            'labels.sheet' => ['ids' => $asset->id]];

        foreach (['login', 'dashboard', 'docs.show', 'settings.edit', 'legal.index', 'assets.index', 'assets.create',
            'support.index', 'labels.index', 'virtual-assets.index', 'virtual-assets.create', 'templates.index',
            'templates.create', 'categories.index', 'categories.create', 'locations.index', 'locations.create',
            'warranty-types.index', 'warranty-types.create', 'tenants.index', 'tenants.create', 'users.index',
            'users.create', 'system.status'] as $name) {
            $pages[$name] = [];
        }

        // Garantie abgelaufen, sonst bliebe die Liste „Veraltete Geräte" leer.
        $asset->update(['purchase_date' => now()->subYears(4), 'warranty_type_id' => $warranty->id]);

        return collect($pages)->map(fn ($parameters, $name) => route($name, $parameters))->all();
    }

    /** @return array<string, list<string>> */
    private function check(string $name, string $url, int $status = 200): array
    {
        $response = $this->followingRedirects()->get($url)->assertStatus($status);

        return array_filter([$name => $this->barriers($response->getContent())]);
    }

    /** @return list<string> gefundene Barrieren, je mit WCAG-Kriterium */
    private function barriers(string $html): array
    {
        $doc = HTMLDocument::createFromString($html, LIBXML_NOERROR);
        $all = fn (string $selector) => iterator_to_array($doc->querySelectorAll($selector));
        $show = fn (Element $el) => substr($doc->saveHtml($el), 0, 90);
        $found = [];

        if (! $doc->documentElement->getAttribute('lang')) {
            $found[] = '3.1.1 html ohne lang';
        }
        if (trim((string) $doc->title) === '') {
            $found[] = '2.4.2 title fehlt';
        }
        if (count($all('main')) !== 1) {
            $found[] = '1.3.1 genau ein main erwartet';
        }
        if (count($all('h1')) !== 1) {
            $found[] = '1.3.1 genau eine h1 erwartet';
        }
        if ($all('.sidebar') && $doc->querySelector('body a')?->getAttribute('href') !== '#inhalt') {
            $found[] = '2.4.1 Sprunglink zum Inhalt fehlt';
        }

        $level = 0;
        foreach ($all('h1, h2, h3, h4, h5, h6') as $heading) {
            $next = (int) substr($heading->localName, 1);
            if ($next > $level + 1) {
                $found[] = '1.3.1 Überschriftenebene übersprungen: '.$show($heading);
            }
            $level = $next;
        }

        $ids = array_map(fn ($el) => $el->id, $all('[id]'));
        foreach (array_diff_assoc($ids, array_unique($ids)) as $id) {
            $found[] = "4.1.1 id doppelt: $id";
        }
        foreach (['for', 'aria-labelledby', 'aria-describedby', 'aria-controls'] as $attribute) {
            foreach ($all("[$attribute]") as $el) {
                foreach (array_diff(explode(' ', $el->getAttribute($attribute)), $ids) as $id) {
                    $found[] = "1.3.1 $attribute zeigt ins Leere: $id";
                }
            }
        }

        foreach ($all('input:not([type=hidden], [type=submit]), select, textarea') as $field) {
            if (! $this->isNamed($field) && ! $field->closest('label')
                && ! ($field->id && $doc->querySelector('label[for="'.$field->id.'"]'))) {
                $found[] = '3.3.2 Feld ohne Beschriftung: '.$show($field);
            }
        }
        foreach ($all('a[href], button, summary, th') as $el) {
            if (trim($el->textContent) === '' && ! $this->isNamed($el) && ! $el->querySelector('[aria-label], img[alt]:not([alt=""])')) {
                $found[] = '4.1.2 Element ohne Namen: '.$show($el);
            }
        }
        foreach ($all('img:not([alt])') as $img) {
            $found[] = '1.1.1 Bild ohne alt: '.$show($img);
        }
        foreach ($all('tr[data-href]') as $row) {
            if (! $row->querySelector('a[href="'.$row->getAttribute('data-href').'"]')) {
                $found[] = '2.1.1 Zeile nur mit der Maus bedienbar (data-href ohne Link): '.$row->getAttribute('data-href');
            }
        }
        foreach ($all('select[data-autosubmit]') as $select) {
            if (! $select->closest('form')?->querySelector('button[type=submit]')) {
                $found[] = '3.2.2 autosubmit ohne Schaltfläche: '.$select->getAttribute('name');
            }
        }
        foreach ($all('[tabindex]') as $el) {
            if ((int) $el->getAttribute('tabindex') > 0) {
                $found[] = '2.4.3 tabindex verändert die Reihenfolge: '.$show($el);
            }
        }
        if (preg_match('/user-scalable=no|maximum-scale/', $html)) {
            $found[] = '1.4.4 Vergrößern gesperrt';
        }

        return $found;
    }

    private function isNamed(Element $el): bool
    {
        return trim((string) $el->getAttribute('aria-label')) !== '' || $el->hasAttribute('aria-labelledby');
    }

    private function contrast(string $a, string $b): float
    {
        $luminance = function (string $hex): float {
            [$r, $g, $b] = array_map(function ($part) {
                $value = hexdec($part) / 255;

                return $value <= 0.04045 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4;
            }, str_split(ltrim($hex, '#'), 2));

            return 0.2126 * $r + 0.7152 * $g + 0.0722 * $b;
        };
        [$dark, $light] = [min($luminance($a), $luminance($b)), max($luminance($a), $luminance($b))];

        return ($light + 0.05) / ($dark + 0.05);
    }
}
