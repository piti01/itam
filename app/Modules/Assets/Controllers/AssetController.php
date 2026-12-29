<?php

namespace App\Modules\Assets\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Asset;
use App\Models\Category;
use App\Models\Location;
use App\Models\Tenant;
use App\Models\WarrantyType;
use App\Modules\Assets\Support\AssetQr;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AssetController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', Asset::class);

        $assets = Asset::with(['category', 'location', 'tenant'])
            ->search($request->query('q'))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->query('status')))
            ->when($request->filled('category'), fn ($q) => $q->where('category_id', $request->query('category')))
            ->when(in_array((int) $request->query('age'), config('assetmanagement.age_filters'), true),
                fn ($q) => $q->olderThan((int) $request->query('age')))
            ->when($request->query('support') === 'expiring', fn ($q) => $q->supportExpiring())
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('assets::index', [
            'assets' => $assets,
            'statuses' => config('assetmanagement.statuses'),
            'categories' => Category::forKind('hardware')->orderBy('name')->get(),
            'ageFilters' => config('assetmanagement.age_filters'),
            'filters' => $request->only(['q', 'status', 'category', 'age', 'support']),
        ]);
    }

    /**
     * Ziel des QR-Codes auf dem Etikett.
     *
     * Angemeldete Benutzer landen direkt beim Gerät (die Detailseite prüft
     * die Berechtigung). Alle anderen werden auf die Anmeldeseite ihres
     * Mandanten geschickt und nach dem Login zum Gerät weitergeleitet.
     */
    public function scan(Request $request, string $publicId): RedirectResponse
    {
        $asset = Asset::withoutGlobalScopes()
            ->with('tenant')
            ->where('public_id', $publicId)
            ->firstOrFail();

        if ($request->user()) {
            return redirect()->route('assets.show', $asset);
        }

        $request->session()->put('url.intended', route('assets.show', $asset));

        return $asset->tenant
            ? redirect()->route('login.tenant', $asset->tenant->slug)
            : redirect()->route('login');
    }

    public function show(Asset $asset)
    {
        $this->authorize('view', $asset);

        $asset->load(['category', 'location', 'tenant', 'warrantyType', 'supportEvents.creator', 'virtualAssets']);

        return view('assets::show', [
            'asset' => $asset,
            'supportTypes' => config('assetmanagement.support_event_types'),
        ]);
    }

    /** Inline-Pflege der Notizen – ohne Umweg über den Bearbeitungsmodus. */
    public function updateNotes(Request $request, Asset $asset): RedirectResponse
    {
        $this->authorize('update', $asset);

        $asset->update($request->validate([
            'notes' => ['nullable', 'string', 'max:5000'],
        ]));

        return redirect()
            ->route('assets.show', $asset)
            ->with('status', __('asset.notes_saved'));
    }

    public function create(Request $request)
    {
        $this->authorize('create', Asset::class);

        // Standard-Status: persönliche Vorgabe des Benutzers, sonst Systemstandard.
        $asset = new Asset([
            'status' => $request->user()->defaultAssetStatus(),
            'tenant_id' => $request->user()->tenant_id,
        ]);

        // Duplizieren: Werte einer Vorlage übernehmen, aber die je Gerät
        // eindeutigen Felder (Seriennummer, Inventar-Nr.) bewusst leer lassen.
        if ($from = $request->query('from')) {
            $source = Asset::where('public_id', $from)->first();
            if ($source) {
                $this->authorize('view', $source);
                $asset->fill($source->only([
                    'tenant_id', 'category_id', 'location_id', 'name',
                    'manufacturer', 'model', 'status', 'assigned_to',
                    'purchase_date', 'warranty_type_id',
                    'purchase_price', 'notes',
                ]));
            }
        } elseif ($tenant = $request->query('tenant')) {
            // Nach „Anlegen & weiteres" den zuletzt gewählten Mandanten vorwählen.
            $asset->tenant_id = $tenant;
        }

        return view('assets::form', $this->formData($asset));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Asset::class);

        $data = $this->validateData($request);

        $serials = $this->splitSerials($request->input('serial_number'));
        $again = $request->input('after') === 'again';

        // Mehrere Seriennummern (Komma/Semikolon getrennt) → je ein Gerät.
        // Die Inventar-Nr. wird dabei je Gerät automatisch vergeben (ein
        // manuell gesetzter Tag wäre für mehrere Geräte nicht eindeutig).
        if (count($serials) > 1) {
            DB::transaction(function () use ($serials, $data) {
                foreach ($serials as $serial) {
                    Asset::create(array_merge($data, [
                        'serial_number' => $serial,
                        'asset_tag' => null,
                    ]));
                }
            });

            $status = __('asset.created_bulk', ['count' => count($serials)]);

            return $again
                ? redirect()->route('assets.create', ['tenant' => $data['tenant_id']])->with('status', $status)
                : redirect()->route('assets.index')->with('status', $status);
        }

        $data['serial_number'] = $serials[0] ?? null;
        $asset = Asset::create($data);

        $status = __('asset.created_named', ['name' => $asset->name, 'tag' => $asset->asset_tag]);

        return $again
            ? redirect()->route('assets.create', ['tenant' => $asset->tenant_id])->with('status', $status)
            : redirect()->route('assets.show', $asset)->with('status', $status);
    }

    public function edit(Asset $asset)
    {
        $this->authorize('update', $asset);

        return view('assets::form', $this->formData($asset));
    }

    public function update(Request $request, Asset $asset): RedirectResponse
    {
        $this->authorize('update', $asset);

        $asset->update($this->validateData($request, $asset));

        return redirect()
            ->route('assets.show', $asset)
            ->with('status', __('asset.saved'));
    }

    public function destroy(Asset $asset): RedirectResponse
    {
        $this->authorize('delete', $asset);

        $name = $asset->name;
        $asset->delete();

        return redirect()
            ->route('assets.index')
            ->with('status', __('asset.deleted_named', ['name' => $name]));
    }

    /**
     * Validierung für Anlegen/Bearbeiten. Stellt sicher, dass Kategorie und
     * Standort zum gewählten Mandanten gehören (keine mandantenübergreifende
     * Zuordnung).
     */
    protected function validateData(Request $request, ?Asset $asset = null): array
    {
        // Nur globale Administratoren wählen den Mandanten frei, alle anderen
        // legen immer beim eigenen an. Bestehende Geräte behalten ihren.
        $user = $request->user();
        $tenantId = $asset?->tenant_id
            ?? ($user->isAdmin() ? $request->input('tenant_id') : $user->tenant_id);

        $data = $request->validate([
            'tenant_id' => [
                $asset ? 'sometimes' : 'required',
                Rule::exists('tenants', 'id'),
            ],
            'name' => ['required', 'string', 'max:255'],
            'asset_tag' => [
                'nullable', 'string', 'max:64',
                Rule::unique('assets', 'asset_tag')->ignore($asset?->id),
            ],
            // Eigene Stammdaten des Mandanten ODER globale (tenant_id NULL).
            'category_id' => [
                'nullable',
                Rule::exists('categories', 'id')
                    ->where(fn ($q) => $q->where('tenant_id', $tenantId)->orWhereNull('tenant_id')),
            ],
            'location_id' => [
                'nullable',
                Rule::exists('locations', 'id')
                    ->where(fn ($q) => $q->where('tenant_id', $tenantId)->orWhereNull('tenant_id')),
            ],
            'manufacturer' => ['nullable', 'string', 'max:255'],
            'model' => ['nullable', 'string', 'max:255'],
            // Es dürfen mehrere Seriennummern (Komma/Semikolon getrennt)
            // eingegeben werden – deshalb ein größeres Limit für die Rohangabe;
            // jede einzelne Nummer muss aber in die Spalte (255) passen.
            'serial_number' => [
                'nullable', 'string', 'max:2000',
                function ($attribute, $value, $fail) {
                    foreach ($this->splitSerials($value) as $serial) {
                        if (mb_strlen($serial) > 255) {
                            $fail(__('asset.serial_too_long'));

                            return;
                        }
                    }
                },
            ],
            'status' => ['required', Rule::in(array_keys(config('assetmanagement.statuses')))],
            'assigned_to' => ['nullable', 'string', 'max:255'],
            'purchase_date' => ['nullable', 'date'],
            // warranty_until wird nicht erfasst, sondern aus der Garantieform
            // abgeleitet (Asset::computeWarrantyUntil()).
            'warranty_type_id' => [
                'nullable',
                Rule::exists('warranty_types', 'id')
                    ->where(fn ($q) => $q->where('tenant_id', $tenantId)->orWhereNull('tenant_id')),
            ],
            'purchase_price' => ['nullable', 'numeric', 'min:0', 'max:9999999.99'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);

        // Beim Bearbeiten den Mandanten nicht aus dem Formular übernehmen.
        if ($asset) {
            unset($data['tenant_id']);
        } else {
            $data['tenant_id'] = $tenantId;
        }

        return $data;
    }

    /**
     * Zerlegt die Seriennummern-Eingabe in einzelne Nummern. Als Trenner
     * gelten Komma und Semikolon – jeweils mit beliebigen Leerzeichen davor
     * oder danach. Leere Teile entfallen, Duplikate werden zusammengefasst.
     *
     * @return array<int, string>
     */
    protected function splitSerials(?string $input): array
    {
        return collect(preg_split('/[;,]+/', (string) $input) ?: [])
            ->map(fn ($serial) => trim($serial))
            ->filter(fn ($serial) => $serial !== '')
            ->unique()
            ->values()
            ->all();
    }

    /** Gemeinsame Daten für das Anlege-/Bearbeiten-Formular. */
    protected function formData(Asset $asset): array
    {
        return [
            'asset' => $asset,
            'tenants' => Tenant::selectableBy(auth()->user())->orderBy('name')->get(),
            'categories' => Category::forKind('hardware')->with('tenant')->orderBy('name')->get(),
            'locations' => Location::with('tenant')->orderBy('name')->get(),
            'warrantyTypes' => WarrantyType::with('tenant')->orderBy('name')->get(),
            'statuses' => config('assetmanagement.statuses'),
        ];
    }
}
