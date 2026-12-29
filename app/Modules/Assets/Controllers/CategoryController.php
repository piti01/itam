<?php

namespace App\Modules\Assets\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Tenant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Erreichbar für System- und Mandanten-Admins (Gate `manage-master-data`).
 * Die Policy-Prüfungen hier sind die zweite, unabhängige Schranke und halten
 * die Grenze dicht: Mandanten-Admins legen nur für den eigenen Mandanten an
 * und können globale (tenant_id NULL) Kategorien weder ändern noch löschen.
 */
class CategoryController extends Controller
{
    public function index()
    {
        $this->authorize('viewAny', Category::class);

        $categories = Category::with('tenant')
            ->withCount('assets')
            ->orderBy('name')
            ->paginate(30);

        return view('assets::categories.index', ['categories' => $categories]);
    }

    public function create()
    {
        $this->authorize('create', Category::class);

        return view('assets::categories.form', [
            'category' => new Category(),
            'tenants' => Tenant::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Category::class);

        Category::create($this->validateData($request));

        return redirect()->route('categories.index')->with('status', __('catalog.created'));
    }

    public function edit(Category $category)
    {
        $this->authorize('update', $category);

        return view('assets::categories.form', [
            'category' => $category,
            'tenants' => Tenant::orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Category $category): RedirectResponse
    {
        $this->authorize('update', $category);

        $category->update($this->validateData($request, $category));

        return redirect()->route('categories.index')->with('status', __('catalog.updated'));
    }

    public function destroy(Category $category): RedirectResponse
    {
        $this->authorize('delete', $category);

        $category->delete();

        return redirect()->route('categories.index')->with('status', __('catalog.deleted'));
    }

    protected function validateData(Request $request, ?Category $category = null): array
    {
        $tenantId = $this->tenantIdFor($request, $category);

        $data = $request->validate([
            // Leer/keine Angabe ⇒ global (nur System-Admins, siehe tenantIdFor).
            'tenant_id' => ['nullable', 'integer', Rule::exists('tenants', 'id')],
            'name' => [
                'required', 'string', 'max:120',
                Rule::unique('categories', 'name')
                    ->where('tenant_id', $tenantId)
                    ->ignore($category?->id),
            ],
            'type' => ['required', Rule::in(Category::TYPES)],
        ]);

        return ['tenant_id' => $tenantId] + $data;
    }
}
