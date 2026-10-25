<?php

namespace App\Modules\Assets\Controllers;

use App\Http\Controllers\Controller;
use App\Models\AssetTemplate;
use App\Models\Category;
use App\Models\Tenant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Gemeinsame Vorlagen (Hardware + virtuell) – global (vom System-Admin, für
 * alle Mandanten) oder mandanteneigen. Erreichbar für System- und
 * Mandanten-Admins (Gate `manage-master-data`); die Policy-Prüfungen sind die
 * zweite, unabhängige Schranke.
 */
class TemplateController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', AssetTemplate::class);

        $types = $this->typeList();

        $templates = AssetTemplate::with(['tenant', 'category'])
            ->when($request->filled('q'), fn ($q) => $q->where('name', 'like', '%'.$request->query('q').'%'))
            ->when(array_key_exists((string) $request->query('type'), $types),
                fn ($q) => $q->where('type', $request->query('type')))
            ->orderBy('name')
            ->paginate(30)
            ->withQueryString();

        return view('assets::templates.index', [
            'templates' => $templates,
            'types' => $types,
            'filters' => $request->only(['q', 'type']),
        ]);
    }

    public function create()
    {
        $this->authorize('create', AssetTemplate::class);

        return view('assets::templates.form', $this->formData(new AssetTemplate(['type' => 'hardware'])));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', AssetTemplate::class);

        AssetTemplate::create($this->validateData($request));

        return redirect()->route('templates.index')->with('status', __('catalog.created'));
    }

    public function edit(AssetTemplate $assetTemplate)
    {
        $this->authorize('update', $assetTemplate);

        return view('assets::templates.form', $this->formData($assetTemplate));
    }

    public function update(Request $request, AssetTemplate $assetTemplate): RedirectResponse
    {
        $this->authorize('update', $assetTemplate);

        $assetTemplate->update($this->validateData($request, $assetTemplate));

        return redirect()->route('templates.index')->with('status', __('catalog.updated'));
    }

    public function destroy(AssetTemplate $assetTemplate): RedirectResponse
    {
        $this->authorize('delete', $assetTemplate);

        $assetTemplate->delete();

        return redirect()->route('templates.index')->with('status', __('catalog.deleted'));
    }

    /**
     * JSON-Autofill fürs Anlege-Formular. `kind` grenzt auf die passende
     * Gruppe ein: „hardware" (Geräte-Formular) oder „virtual" (virtuelles
     * Formular).
     */
    public function suggest(Request $request): JsonResponse
    {
        $this->authorize('viewAny', AssetTemplate::class);

        $request->validate([
            'tenant' => ['required', Rule::exists('tenants', 'id')],
            'kind' => ['nullable', Rule::in(['hardware', 'virtual'])],
            'q' => ['nullable', 'string', 'max:120'],
        ]);

        $user = $request->user();
        $tenantId = (int) $request->query('tenant');

        // Nur globale Administratoren dürfen für einen beliebigen Mandanten abfragen.
        if (! $user->isAdmin()) {
            abort_if($user->tenant_id === null || $user->tenant_id !== $tenantId, 403);
        }

        // Eigene Vorlagen des Mandanten UND globale (tenant_id NULL).
        $items = AssetTemplate::withoutGlobalScopes()
            ->with('category')
            ->where(fn ($q) => $q->where('tenant_id', $tenantId)->orWhereNull('tenant_id'))
            ->ofKind($request->query('kind'))
            ->search($request->query('q'))
            ->orderBy('name')
            ->limit(8)
            ->get()
            ->map(fn (AssetTemplate $t) => [
                'name' => $t->name,
                'type' => $t->type,
                'category_id' => $t->category_id,
                'category_name' => $t->category?->name,
                'manufacturer' => $t->manufacturer,
                'model' => $t->model,
                'publisher' => $t->publisher,
                'version' => $t->version,
            ]);

        return response()->json($items);
    }

    protected function validateData(Request $request, ?AssetTemplate $template = null): array
    {
        // Nur globale Administratoren wählen den Mandanten frei (leer = global).
        $user = $request->user();
        $tenantId = $template?->tenant_id
            ?? ($user->isAdmin()
                ? ($request->input('tenant_id') === null ? null : (int) $request->input('tenant_id'))
                : $user->tenant_id);

        $data = $request->validate([
            'tenant_id' => ['nullable', Rule::exists('tenants', 'id')],
            'type' => ['required', Rule::in(array_keys($this->typeList()))],
            'name' => [
                'required', 'string', 'max:191',
                Rule::unique('asset_templates', 'name')
                    ->where(fn ($q) => $tenantId === null ? $q->whereNull('tenant_id') : $q->where('tenant_id', $tenantId))
                    ->where('type', $request->input('type'))
                    ->ignore($template?->id),
            ],
            // Eine globale Vorlage darf nur globale Kategorien referenzieren; eine
            // mandanteneigene ihre eigenen ODER globale.
            'category_id' => ['nullable', Rule::exists('categories', 'id')
                ->where(fn ($q) => $q->where('tenant_id', $tenantId)->orWhereNull('tenant_id'))],
            'manufacturer' => ['nullable', 'string', 'max:255'],
            'model' => ['nullable', 'string', 'max:255'],
            'publisher' => ['nullable', 'string', 'max:255'],
            'version' => ['nullable', 'string', 'max:100'],
        ]);

        if ($template) {
            unset($data['tenant_id']);
        } else {
            $data['tenant_id'] = $tenantId;
        }

        return $data;
    }

    protected function formData(AssetTemplate $template): array
    {
        return [
            'template' => $template,
            'tenants' => Tenant::orderBy('name')->get(),
            'categories' => Category::with('tenant')->orderBy('name')->get(),
            'types' => $this->typeList(),
        ];
    }

    /**
     * Auswählbare Vorlagen-Typen: Hardware plus die virtuellen Typen aus der
     * Konfiguration.
     *
     * @return array<string, string> Schlüssel => Sichtbarkeitsgruppe (hardware|virtual)
     */
    protected function typeList(): array
    {
        $types = ['hardware' => 'hardware'];

        foreach (array_keys((array) config('assetmanagement.virtual_asset_types')) as $key) {
            $types[$key] = 'virtual';
        }

        return $types;
    }
}
