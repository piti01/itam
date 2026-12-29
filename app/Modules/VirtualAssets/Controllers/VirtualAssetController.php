<?php

namespace App\Modules\VirtualAssets\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Asset;
use App\Models\Category;
use App\Models\Tenant;
use App\Models\VirtualAsset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class VirtualAssetController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', VirtualAsset::class);

        $types = (array) config('assetmanagement.virtual_asset_types');

        $assets = VirtualAsset::with(['category', 'tenant'])
            ->when(array_key_exists((string) $request->query('type'), $types),
                fn ($q) => $q->ofType($request->query('type')))
            ->search($request->query('q'))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->query('status')))
            ->when($request->filled('category'), fn ($q) => $q->where('category_id', $request->query('category')))
            ->when($request->query('support') === 'expiring', fn ($q) => $q->supportExpiring())
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('virtual::index', [
            'assets' => $assets,
            'types' => $types,
            'statuses' => config('assetmanagement.virtual_statuses'),
            'categories' => Category::forKind('virtual')->orderBy('name')->get(),
            'filters' => $request->only(['q', 'type', 'status', 'category', 'support']),
        ]);
    }

    public function show(VirtualAsset $virtualAsset)
    {
        $this->authorize('view', $virtualAsset);

        $virtualAsset->load(['category', 'tenant', 'assets', 'productKeyOwner']);

        return view('virtual::show', [
            'asset' => $virtualAsset,
        ]);
    }

    public function create(Request $request)
    {
        $this->authorize('create', VirtualAsset::class);

        // Typ aus der gefilterten Liste vorbelegen, sonst „software".
        $types = array_keys((array) config('assetmanagement.virtual_asset_types'));
        $type = in_array($request->query('type'), $types, true) ? $request->query('type') : 'software';

        return view('virtual::form', $this->formData(new VirtualAsset([
            'tenant_id' => $request->user()->tenant_id,
            'status' => 'active',
            'type' => $type,
        ])));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', VirtualAsset::class);

        $data = $this->validateData($request);
        $assetIds = $data['asset_ids'] ?? [];
        unset($data['asset_ids']);

        $asset = VirtualAsset::create($data);
        $asset->assets()->sync($assetIds);

        return redirect()
            ->route('virtual-assets.show', $asset)
            ->with('status', __('virtual.created_named', ['name' => $asset->name, 'tag' => $asset->asset_tag]));
    }

    public function edit(VirtualAsset $virtualAsset)
    {
        $this->authorize('update', $virtualAsset);

        $virtualAsset->load('assets');

        return view('virtual::form', $this->formData($virtualAsset));
    }

    public function update(Request $request, VirtualAsset $virtualAsset): RedirectResponse
    {
        $this->authorize('update', $virtualAsset);

        $data = $this->validateData($request, $virtualAsset);
        $assetIds = $data['asset_ids'] ?? [];
        unset($data['asset_ids']);

        $virtualAsset->update($data);
        $virtualAsset->assets()->sync($assetIds);

        return redirect()
            ->route('virtual-assets.show', $virtualAsset)
            ->with('status', __('virtual.saved'));
    }

    public function destroy(VirtualAsset $virtualAsset): RedirectResponse
    {
        $this->authorize('delete', $virtualAsset);

        $name = $virtualAsset->name;
        $virtualAsset->delete();

        return redirect()
            ->route('virtual-assets.index')
            ->with('status', __('virtual.deleted_named', ['name' => $name]));
    }

    /**
     * Validierung fürs Anlegen/Bearbeiten. Kategorie und verknüpfte Geräte
     * müssen zum gewählten Mandanten gehören (keine mandantenübergreifende
     * Zuordnung).
     */
    protected function validateData(Request $request, ?VirtualAsset $asset = null): array
    {
        // Nur globale Administratoren wählen den Mandanten frei, alle anderen
        // legen immer beim eigenen an. Bestehende Assets behalten ihren.
        $user = $request->user();
        $tenantId = $asset?->tenant_id
            ?? ($user->isAdmin() ? $request->input('tenant_id') : $user->tenant_id);

        $data = $request->validate([
            'tenant_id' => [
                $asset ? 'sometimes' : 'required',
                Rule::exists('tenants', 'id'),
            ],
            'type' => ['required', Rule::in(array_keys(config('assetmanagement.virtual_asset_types')))],
            'name' => ['required', 'string', 'max:255'],
            'asset_tag' => [
                'nullable', 'string', 'max:64',
                Rule::unique('virtual_assets', 'asset_tag')->ignore($asset?->id),
            ],
            // Eigene Kategorien des Mandanten ODER globale (tenant_id NULL).
            'category_id' => [
                'nullable',
                Rule::exists('categories', 'id')
                    ->where(fn ($q) => $q->where('tenant_id', $tenantId)->orWhereNull('tenant_id')),
            ],
            'status' => ['required', Rule::in(array_keys(config('assetmanagement.virtual_statuses')))],
            'assigned_to' => ['nullable', 'string', 'max:255'],
            'publisher' => ['nullable', 'string', 'max:255'],
            'version' => ['nullable', 'string', 'max:100'],
            // Nur das im Browser erzeugte Chiffrat, nie der Klartext-Key.
            'product_key_cipher' => ['nullable', 'string', 'max:2000'],
            'license_type' => ['nullable', 'string', 'max:100'],
            'seats' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'provider' => ['nullable', 'string', 'max:255'],
            'account_ref' => ['nullable', 'string', 'max:255'],
            'recurring_cost' => ['nullable', 'numeric', 'min:0', 'max:9999999.99'],
            'billing_cycle' => ['nullable', Rule::in(config('assetmanagement.billing_cycles'))],
            'host_ref' => ['nullable', 'string', 'max:255'],
            'hostname' => ['nullable', 'string', 'max:255'],
            'ip_address' => ['nullable', 'string', 'max:45'],
            'os' => ['nullable', 'string', 'max:255'],
            'vcpu' => ['nullable', 'integer', 'min:0', 'max:65535'],
            'ram_gb' => ['nullable', 'integer', 'min:0', 'max:4294967295'],
            'disk_gb' => ['nullable', 'integer', 'min:0', 'max:4294967295'],
            'purchase_date' => ['nullable', 'date'],
            'expires_on' => ['nullable', 'date'],
            'purchase_price' => ['nullable', 'numeric', 'min:0', 'max:9999999.99'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'asset_ids' => ['nullable', 'array'],
            'asset_ids.*' => [Rule::exists('assets', 'id')->where('tenant_id', $tenantId)],
        ]);

        // Sitzplatz-Grenze: Eine Lizenz mit N Sitzen darf höchstens N Geräten
        // zugeordnet werden. Das (N+1)-te führt zu einer sichtbaren Warnung.
        $seats = $data['seats'] ?? null;
        if ($seats !== null && (int) $seats > 0 && count($data['asset_ids'] ?? []) > (int) $seats) {
            throw ValidationException::withMessages([
                'asset_ids' => __('virtual.seats_exceeded', [
                    'seats' => (int) $seats,
                    'count' => count($data['asset_ids']),
                ]),
            ]);
        }

        // Produkt-Key: Ein neues Chiffrat wird dem aktuellen Benutzer als
        // Eigentümer zugeordnet (nur er kann es später entschlüsseln). Fehlt das
        // Feld, bleibt ein evtl. bestehender Key unverändert; ein leerer Wert
        // wird ignoriert (kein versehentliches Überschreiben).
        if (array_key_exists('product_key_cipher', $data)) {
            if (($data['product_key_cipher'] ?? '') === '') {
                unset($data['product_key_cipher']);
            } else {
                $data['product_key_owner_id'] = $request->user()->id;
            }
        }

        // Beim Bearbeiten den Mandanten nicht aus dem Formular übernehmen.
        if ($asset) {
            unset($data['tenant_id']);
        } else {
            $data['tenant_id'] = $tenantId;
        }

        return $data;
    }

    /** Gemeinsame Daten fürs Anlege-/Bearbeiten-Formular. */
    protected function formData(VirtualAsset $asset): array
    {
        $types = (array) config('assetmanagement.virtual_asset_types');

        // Feld -> Liste der Typen, in denen es erscheint. Steuert im Formular
        // das Ein-/Ausblenden je Typ (data-types). Bewusst hier statt im Blade,
        // denn ein mehrzeiliger @php-Block in der View bringt die
        // Variablen-Sichtbarkeit durcheinander.
        $fieldTypes = [];
        foreach ($types as $typeKey => $cfg) {
            foreach (($cfg['fields'] ?? []) as $field) {
                $fieldTypes[$field][] = $typeKey;
            }
        }

        return [
            'asset' => $asset,
            'tenants' => Tenant::selectableBy(auth()->user())->orderBy('name')->get(),
            'categories' => Category::forKind('virtual')->with('tenant')->orderBy('name')->get(),
            'assets' => Asset::with('tenant')->orderBy('name')->get(),
            'types' => $types,
            'fieldTypes' => array_map(fn ($list) => implode(' ', $list), $fieldTypes),
            'statuses' => config('assetmanagement.virtual_statuses'),
            'billingCycles' => config('assetmanagement.billing_cycles'),
            'linkedIds' => $asset->exists ? $asset->assets->pluck('id')->all() : [],
        ];
    }
}
