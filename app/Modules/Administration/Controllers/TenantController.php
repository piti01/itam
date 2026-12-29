<?php

namespace App\Modules\Administration\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Support\ImageReencoder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use RuntimeException;

/**
 * Die Routen liegen zusätzlich hinter der admin-Middleware. Die
 * Policy-Prüfungen hier sind die zweite, unabhängige Schranke: Die
 * TenantPolicy verweigert jedem außer dem globalen Administrator
 * (der über Gate::before durchgelassen wird).
 */
class TenantController extends Controller
{
    public function index()
    {
        $this->authorize('viewAny', Tenant::class);

        $tenants = Tenant::withCount(['users', 'assets'])
            ->orderBy('name')
            ->paginate(25);

        return view('admin::tenants.index', ['tenants' => $tenants]);
    }

    public function show(Tenant $tenant)
    {
        $this->authorize('view', $tenant);

        $tenant->loadCount(['users', 'assets']);
        $tenant->load(['users']);

        return view('admin::tenants.show', ['tenant' => $tenant]);
    }

    public function create()
    {
        $this->authorize('create', Tenant::class);

        return view('admin::tenants.form', ['tenant' => new Tenant(['is_active' => true])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Tenant::class);

        $tenant = Tenant::create($this->validateData($request));
        $this->handleLogo($request, $tenant);

        return redirect()->route('tenants.show', $tenant)->with('status', __('tenant.created'));
    }

    public function edit(Tenant $tenant)
    {
        $this->authorize('update', $tenant);

        return view('admin::tenants.form', ['tenant' => $tenant]);
    }

    public function update(Request $request, Tenant $tenant): RedirectResponse
    {
        $this->authorize('update', $tenant);

        $tenant->update($this->validateData($request, $tenant));
        $this->handleLogo($request, $tenant);

        return redirect()->route('tenants.show', $tenant)->with('status', __('tenant.updated'));
    }

    public function destroy(Tenant $tenant): RedirectResponse
    {
        $this->authorize('delete', $tenant);

        // Der Fremdschlüssel löscht kaskadierend – daher alles prüfen, was verloren ginge.
        if ($tenant->assets()->exists() || $tenant->virtualAssets()->exists() || $tenant->users()->exists()) {
            return back()->with('error', __('tenant.delete_blocked'));
        }

        $tenant->delete();
        $tenant->logo_path && Storage::disk('public')->delete($tenant->logo_path);

        return redirect()->route('tenants.index')->with('status', __('tenant.deleted'));
    }

    /**
     * Logo speichern bzw. entfernen.
     *
     * Läuft bewusst getrennt von validateData(): Die Datei landet nicht als
     * Attribut am Modell, sondern erst nach erfolgreichem Speichern auf der
     * Platte – so bleibt bei einem Validierungsfehler keine Datei zurück.
     *
     * Gespeichert wird nie die hochgeladene Datei selbst, sondern ein aus
     * ihren Pixeln neu erzeugtes PNG (siehe ImageReencoder). Damit kann unter
     * dem Document-Root nichts liegen, was ein Webserver als etwas anderes
     * als ein Bild auffassen könnte.
     */
    protected function handleLogo(Request $request, Tenant $tenant): void
    {
        $old = $tenant->logo_path;

        if ($request->boolean('remove_logo')) {
            $tenant->update(['logo_path' => null]);
            $old && Storage::disk('public')->delete($old);

            return;
        }

        if (! $request->hasFile('logo')) {
            return;
        }

        try {
            $png = ImageReencoder::toPng($request->file('logo'));
        } catch (RuntimeException $e) {
            throw ValidationException::withMessages(['logo' => $e->getMessage()]);
        }

        // Zufälliger Name, feste Endung – der Dateiname des Uploads wird nie übernommen.
        $path = 'tenant-logos/'.Str::random(40).'.png';
        Storage::disk('public')->put($path, $png);

        $tenant->update(['logo_path' => $path]);

        // Vorgänger erst löschen, wenn der neue Pfad sicher gespeichert ist.
        $old && Storage::disk('public')->delete($old);
    }

    protected function validateData(Request $request, ?Tenant $tenant = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'owner_type' => ['required', Rule::in(['company', 'private'])],
            'asset_tag_prefix' => [
                'nullable', 'string', 'min:2', 'max:12', 'regex:/^[A-Za-z0-9]+$/',
                Rule::unique('tenants', 'asset_tag_prefix')->ignore($tenant?->id),
            ],
            'slug' => [
                'nullable', 'string', 'max:160', 'alpha_dash',
                Rule::unique('tenants', 'slug')->ignore($tenant?->id),
            ],
            'contact_name' => ['nullable', 'string', 'max:160'],
            'contact_email' => ['nullable', 'email', 'max:200'],
            'phone' => ['nullable', 'string', 'max:60'],
            'notes' => ['nullable', 'string', 'max:5000'],
            // Kein SVG: das kann Skripte enthalten und würde von der eigenen
            // Domain ausgeliefert werden (gespeichertes XSS).
            'logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:1024'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        // Die Datei wird separat in handleLogo() verarbeitet, nicht am Modell.
        unset($data['logo']);

        $data['is_active'] = $request->boolean('is_active');

        // Leer = automatisch (beim Anlegen, siehe Tenant::booted) bzw. unverändert.
        if (empty($data['slug'])) {
            unset($data['slug']);
        }

        // Präfix immer in Großbuchstaben; leer lassen = automatisch erzeugen.
        $data['asset_tag_prefix'] = ($data['asset_tag_prefix'] ?? null)
            ? strtoupper($data['asset_tag_prefix'])
            : ($tenant?->asset_tag_prefix ?: Tenant::generateUniquePrefix());

        return $data;
    }
}
