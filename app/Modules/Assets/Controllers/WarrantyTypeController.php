<?php

namespace App\Modules\Assets\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Asset;
use App\Models\Tenant;
use App\Models\WarrantyType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Garantie-/Supportformen – global (vom System-Admin, für alle Mandanten) oder
 * mandanteneigen.
 *
 * Erreichbar für System- und Mandanten-Admins (Gate `manage-master-data`). Die
 * Policy-Prüfungen sind die zweite, unabhängige Schranke – siehe
 * CategoryController.
 */
class WarrantyTypeController extends Controller
{
    public function index()
    {
        $this->authorize('viewAny', WarrantyType::class);

        $warrantyTypes = WarrantyType::with('tenant')
            ->withCount('assets')
            ->orderBy('name')
            ->paginate(30);

        return view('assets::warranty-types.index', ['warrantyTypes' => $warrantyTypes]);
    }

    public function create()
    {
        $this->authorize('create', WarrantyType::class);

        return view('assets::warranty-types.form', [
            'warrantyType' => new WarrantyType(),
            'tenants' => Tenant::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', WarrantyType::class);

        WarrantyType::create($this->validateData($request));

        return redirect()->route('warranty-types.index')->with('status', __('catalog.created'));
    }

    public function edit(WarrantyType $warrantyType)
    {
        $this->authorize('update', $warrantyType);

        return view('assets::warranty-types.form', [
            'warrantyType' => $warrantyType,
            'tenants' => Tenant::orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, WarrantyType $warrantyType): RedirectResponse
    {
        $this->authorize('update', $warrantyType);

        $warrantyType->update($this->validateData($request, $warrantyType));

        return redirect()->route('warranty-types.index')->with('status', __('catalog.updated'));
    }

    public function destroy(WarrantyType $warrantyType): RedirectResponse
    {
        $this->authorize('delete', $warrantyType);

        // Geräte merken, deren Zuordnung durch das Löschen entfällt (FK
        // nullOnDelete). Ihr zwischengespeichertes „Garantie bis" muss danach
        // neu berechnet werden (→ null), sonst bliebe es veraltet stehen.
        $assetIds = Asset::withoutGlobalScopes()
            ->where('warranty_type_id', $warrantyType->id)
            ->pluck('id');

        $warrantyType->delete();

        if ($assetIds->isNotEmpty()) {
            Asset::withoutGlobalScopes()
                ->whereIn('id', $assetIds)
                ->chunkById(500, fn ($assets) => $assets->each->save());
        }

        return redirect()->route('warranty-types.index')->with('status', __('catalog.deleted'));
    }

    protected function validateData(Request $request, ?WarrantyType $warrantyType = null): array
    {
        // Nur globale Administratoren wählen den Mandanten frei (leer = global).
        $user = $request->user();
        $tenantId = $warrantyType?->tenant_id
            ?? ($user->isAdmin()
                ? ($request->input('tenant_id') === null ? null : (int) $request->input('tenant_id'))
                : $user->tenant_id);

        $data = $request->validate([
            'tenant_id' => ['nullable', Rule::exists('tenants', 'id')],
            'name' => [
                'required', 'string', 'max:160',
                Rule::unique('warranty_types', 'name')
                    ->where(fn ($q) => $tenantId === null ? $q->whereNull('tenant_id') : $q->where('tenant_id', $tenantId))
                    ->ignore($warrantyType?->id),
            ],
            'description' => ['nullable', 'string', 'max:255'],
            // Gültigkeitsdauer in Monaten (Pflichtangabe) – daraus wird „Garantie
            // bis" der zugeordneten Geräte berechnet (Kaufdatum + Dauer).
            'validity_months' => ['required', 'integer', 'min:1', 'max:600'],
        ]);

        if ($warrantyType) {
            unset($data['tenant_id']);
        } else {
            $data['tenant_id'] = $tenantId;
        }

        return $data;
    }
}
