<?php

namespace App\Modules\Assets\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Location;
use App\Models\Tenant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Erreichbar für System- und Mandanten-Admins (Gate `manage-master-data`).
 * Die Policy-Prüfungen sind die zweite, unabhängige Schranke – siehe
 * CategoryController.
 */
class LocationController extends Controller
{
    public function index()
    {
        $this->authorize('viewAny', Location::class);

        $locations = Location::with('tenant')
            ->withCount('assets')
            ->orderBy('name')
            ->paginate(30);

        return view('assets::locations.index', ['locations' => $locations]);
    }

    public function create()
    {
        $this->authorize('create', Location::class);

        return view('assets::locations.form', [
            'location' => new Location(),
            'tenants' => Tenant::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Location::class);

        Location::create($this->validateData($request));

        return redirect()->route('locations.index')->with('status', __('catalog.created'));
    }

    public function edit(Location $location)
    {
        $this->authorize('update', $location);

        return view('assets::locations.form', [
            'location' => $location,
            'tenants' => Tenant::orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Location $location): RedirectResponse
    {
        $this->authorize('update', $location);

        $location->update($this->validateData($request, $location));

        return redirect()->route('locations.index')->with('status', __('catalog.updated'));
    }

    public function destroy(Location $location): RedirectResponse
    {
        $this->authorize('delete', $location);

        $location->delete();

        return redirect()->route('locations.index')->with('status', __('catalog.deleted'));
    }

    protected function validateData(Request $request, ?Location $location = null): array
    {
        $data = $request->validate([
            // Leer/keine Angabe ⇒ global (nur System-Admins, siehe unten).
            'tenant_id' => ['nullable', Rule::exists('tenants', 'id')],
            'name' => ['required', 'string', 'max:160'],
            'address' => ['nullable', 'string', 'max:255'],
        ]);

        if ($location) {
            unset($data['tenant_id']);
        } else {
            /*
             * Nur globale Administratoren wählen den Mandanten frei (leer =
             * global). Für alle anderen zählt der eigene Mandant, egal was im
             * Formularfeld steht – sonst ließen sich Datensätze bei fremden
             * Mandanten anlegen.
             */
            $user = $request->user();
            $data['tenant_id'] = $user->isAdmin()
                ? ($request->input('tenant_id') === null ? null : (int) $request->input('tenant_id'))
                : $user->tenant_id;
        }

        return $data;
    }
}
