<?php

namespace App\Modules\Administration\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Die Routen liegen zusätzlich hinter der admin-Middleware. Die
 * Policy-Prüfungen hier sind die zweite, unabhängige Schranke: Die
 * UserPolicy verweigert jedem außer dem globalen Administrator
 * (der über Gate::before durchgelassen wird).
 */
class UserController extends Controller
{
    public function index()
    {
        $this->authorize('viewAny', User::class);

        $users = User::with('tenant')
            ->orderBy('name')
            ->paginate(25);

        return view('admin::users.index', ['users' => $users]);
    }

    public function create()
    {
        $this->authorize('create', User::class);

        return view('admin::users.form', [
            'user' => new User(['role' => User::ROLE_CUSTOMER]),
            'tenants' => Tenant::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', User::class);

        $data = $this->validateData($request);
        $data['password'] = $request->input('password');

        User::create($data);

        return redirect()->route('users.index')->with('status', __('user.created'));
    }

    public function edit(User $user)
    {
        $this->authorize('update', $user);

        return view('admin::users.form', [
            'user' => $user,
            'tenants' => Tenant::orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $this->authorize('update', $user);

        $data = $this->validateData($request, $user);

        // Letzten Admin nicht zum Kunden herabstufen.
        if ($user->isAdmin()
            && $data['role'] !== User::ROLE_ADMIN
            && User::where('role', User::ROLE_ADMIN)->count() <= 1) {
            return back()->with('error', __('user.last_admin'))->withInput();
        }

        DB::transaction(function () use ($request, $user, $data) {
            $user->update($data);

            if ($request->filled('password')) {
                $user->resetPassword($request->input('password'));
            }
        });

        return redirect()->route('users.index')->with('status', __('user.updated'));
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        $this->authorize('delete', $user);

        if ($user->is($request->user())) {
            return back()->with('error', __('user.cannot_delete_self'));
        }

        if ($user->isAdmin() && User::where('role', User::ROLE_ADMIN)->count() <= 1) {
            return back()->with('error', __('user.last_admin_delete'));
        }

        $user->delete();

        return redirect()->route('users.index')->with('status', __('user.deleted'));
    }

    protected function validateData(Request $request, ?User $user = null): array
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'email' => [
                'required', 'email', 'max:200',
                Rule::unique('users', 'email')->ignore($user?->id),
            ],
            'role' => ['required', Rule::in([User::ROLE_ADMIN, User::ROLE_TENANT_ADMIN, User::ROLE_CUSTOMER])],
            'tenant_id' => [
                'nullable',
                Rule::requiredIf(fn () => $request->input('role') !== User::ROLE_ADMIN),
                Rule::exists('tenants', 'id'),
            ],
            // Gleiche Anforderungen wie bei der Selbstbedienung (User::passwordRules).
            'password' => User::passwordRules(required: ! $user),
        ]);

        // Administratoren sind nicht an einen Mandanten gebunden.
        if ($validated['role'] === User::ROLE_ADMIN) {
            $validated['tenant_id'] = null;
        }

        /*
         * Einzelrechte gelten nur für Kunden – Administratoren und
         * Mandanten-Administratoren dürfen ohnehin alles. Für sie werden die
         * Flags zurückgesetzt, damit die Anzeige nicht in die Irre führt.
         */
        foreach (array_keys(User::PERMISSIONS) as $permission) {
            $validated[$permission] = $validated['role'] === User::ROLE_CUSTOMER
                && $request->boolean($permission);
        }

        unset($validated['password']); // Passwort wird im Aufrufer gesetzt.

        return $validated;
    }
}
