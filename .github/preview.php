#!/usr/bin/env php
<?php

/*
 * Rendert die Vorschau der README: .github/preview.webp
 *
 *   php .github/preview.php
 *
 * Arbeitet mit erfundenen Daten in einer Datenbank im Speicher; die eingerichtete Datenbank bleibt unberührt.
 * Braucht die GD-Erweiterung mit WebP und Firefox. Liegt er nicht am üblichen Ort: FIREFOX=/pfad
 */

use App\Models\Asset;
use App\Models\Category;
use App\Models\Location;
use App\Models\SupportEvent;
use App\Models\Tenant;
use App\Models\User;
use App\Models\VirtualAsset;
use App\Models\WarrantyType;
use App\Support\Tenancy\TenantManager;
use Illuminate\Contracts\Console\Kernel as ConsoleKernel;
use Illuminate\Contracts\Http\Kernel as HttpKernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Date;

function fail(string $message): never
{
    fwrite(STDERR, "FEHLER: $message\n");
    exit(1);
}

$root = dirname(__DIR__);
$target = "$root/.github/preview.webp";

$firefox = getenv('FIREFOX') ?: (PHP_OS_FAMILY === 'Darwin' ? '/Applications/Firefox.app/Contents/MacOS/firefox' : '/usr/bin/firefox');
is_executable($firefox) || fail("Firefox nicht gefunden: $firefox");
function_exists('imagewebp') || fail('GD fehlt oder kann kein WebP.');

require "$root/vendor/autoload.php";
$app = require "$root/bootstrap/app.php";
$app->make(ConsoleKernel::class)->bootstrap();

// Nach dem Laden setzen: So gilt es auch bei gespeichertem Config-Cache.
config([
    'app.env' => 'local',
    'app.key' => 'base64:'.base64_encode(random_bytes(32)),
    'app.locale' => 'de',
    'database.default' => 'preview',
    'database.connections.preview' => ['driver' => 'sqlite', 'database' => ':memory:', 'foreign_key_constraints' => true],
    'session.driver' => 'array',
    'cache.default' => 'array',
]);

// Fester Tag, damit sich das Bild nur mit der Oberfläche ändert.
Date::setTestNow('2026-12-01 09:00:00');
app(TenantManager::class)->setUnrestricted(true);
Artisan::call('migrate', ['--force' => true]);

$tenant = Tenant::create(['name' => 'Muster Maschinenbau GmbH', 'asset_tag_prefix' => 'MMB', 'slug' => 'muster', 'is_active' => true]);
$warranty = WarrantyType::create(['name' => 'Herstellergarantie 36 Monate', 'description' => 'Vor-Ort-Service am nächsten Werktag', 'validity_months' => 36]);
$admin = User::create(['name' => 'Alex Beispiel', 'email' => 'admin@example.org', 'password' => bin2hex(random_bytes(16)), 'role' => User::ROLE_ADMIN, 'locale' => 'de']);
$asset = Asset::create([
    'tenant_id' => $tenant->id,
    'category_id' => Category::create(['name' => 'Notebook', 'type' => 'hardware'])->id,
    'location_id' => Location::create(['tenant_id' => $tenant->id, 'name' => 'Zentrale, 2. OG'])->id,
    'warranty_type_id' => $warranty->id,
    'name' => 'Notebook Entwicklung',
    'manufacturer' => 'Lenovo',
    'model' => 'ThinkPad T14 Gen 5',
    'serial_number' => 'SN-49082067',
    'status' => 'in_use',
    'assigned_to' => 'Kim Muster',
    'purchase_date' => '2025-03-03',
    'notes' => 'Dockingstation steht am Arbeitsplatz.',
]);
foreach (['Microsoft 365 Business Premium', 'Adobe Acrobat Pro'] as $name) {
    $asset->virtualAssets()->attach(VirtualAsset::create(['tenant_id' => $tenant->id, 'type' => 'software', 'name' => $name, 'status' => 'active']));
}
foreach (['2026-10-14' => ['repair', 'Akku getauscht'], '2026-06-02' => ['update', 'BIOS aktualisiert']] as $date => [$type, $title]) {
    SupportEvent::create(['tenant_id' => $tenant->id, 'asset_id' => $asset->id, 'occurred_on' => $date, 'type' => $type, 'title' => $title, 'created_by' => $admin->id]);
}

Auth::setUser($admin);
$response = $app->make(HttpKernel::class)->handle(Request::create(route('assets.show', $asset, false)));
$response->getStatusCode() === 200 || fail('Seite antwortet mit '.$response->getStatusCode().'.');

// Als einzelne Datei öffnen: CSS einbetten, Skripte weglassen. Der Cookie-Hinweis bleibt dadurch ausgeblendet.
$html = preg_replace('~<script\b.*?</script>~s', '', $response->getContent());
$html = preg_replace_callback('~<link rel="stylesheet"[^>]*>~', fn () => '<style>'.file_get_contents("$root/public/css/app.css").'</style>', $html, -1, $styles);
$styles === 1 || fail('Stylesheet nicht gefunden.');

$dir = sys_get_temp_dir().'/itam-preview-'.bin2hex(random_bytes(6));
mkdir($dir, 0700);
file_put_contents("$dir/page.html", $html);

// Eigenes Profil, damit ein geöffneter Firefox nicht angefasst wird.
mkdir("$dir/profile");
$process = proc_open([
    $firefox, '--headless', '--no-remote', '--profile', "$dir/profile",
    '--window-size=1280,800', '--screenshot', "$dir/page.png", "file://$dir/page.html",
], [1 => ['file', "$dir/log", 'w'], 2 => ['file', "$dir/log", 'a']], $pipes);

for ($i = 0; $i < 60 && proc_get_status($process)['running']; $i++) {
    usleep(500_000);
}
proc_terminate($process);
proc_close($process);

$image = is_file("$dir/page.png") ? imagecreatefrompng("$dir/page.png") : false;
$image && imagewebp($image, $target, 85) || fail("Aufnahme fehlgeschlagen, siehe $dir/log");

app('files')->deleteDirectory($dir);
echo 'Geschrieben: .github/preview.webp ('.round(filesize($target) / 1024)." KB)\n";
