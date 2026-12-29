<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginController extends Controller
{
    public function show(Request $request)
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        return view('auth.login', ['tenant' => null]);
    }

    /**
     * Mandantenspezifische Anmeldeseite (/login/{slug}).
     *
     * Zeigt Logo und Name des Mandanten – sonst identisch zur allgemeinen
     * Anmeldung. Die Zugangsdaten entscheiden weiterhin allein darüber, wer
     * hereinkommt; der Mandant im Pfad ist reine Aufmachung.
     */
    public function showForTenant(Request $request, Tenant $tenant)
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        return view('auth.login', ['tenant' => $tenant]);
    }

    /** Wie lange „Angemeldet bleiben" gilt. */
    protected const REMEMBER_DAYS = 30;

    public function store(Request $request, ?Tenant $tenant = null): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string'],
        ]);

        $this->ensureIsNotRateLimited($request);

        /*
         * Über eine mandantenspezifische Anmeldeseite kommen ausschließlich
         * Benutzer dieses Mandanten herein. Die Einschränkung hängt an der
         * aufgerufenen Adresse, nicht an einem Formularfeld – sie lässt sich
         * also nicht durch Manipulation der Eingabe umgehen. Administratoren
         * ohne Mandanten nutzen weiterhin die allgemeine Anmeldung.
         */
        if ($tenant) {
            $credentials['tenant_id'] = $tenant->id;
        }

        // Benutzer deaktivierter Mandanten gelten als unbekannt.
        $credentials[] = fn ($query) => $query->whereDoesntHave(
            'tenant', fn ($tenant) => $tenant->where('is_active', false)
        );

        // Dauer der Remember-Me-Cookies begrenzen (Standard wären 5 Jahre).
        Auth::guard('web')->setRememberDuration(60 * 24 * self::REMEMBER_DAYS);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            RateLimiter::hit($this->throttleKey($request));

            throw ValidationException::withMessages([
                'email' => __('auth_ui.failed'),
            ]);
        }

        RateLimiter::clear($this->throttleKey($request));

        // Session-Fixation verhindern.
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        // Mandanten des Benutzers vor dem Abmelden merken, um auf dessen
        // Anmeldeseite zurückzuleiten (Mandanten-Admins und Kunden). Globale
        // Administratoren ohne Mandant landen auf der allgemeinen Anmeldung.
        $tenant = $request->user()?->tenant;

        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return $tenant
            ? redirect()->route('login.tenant', $tenant->slug)
            : redirect()->route('login');
    }

    protected function ensureIsNotRateLimited(Request $request): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey($request), 5)) {
            return;
        }

        $seconds = RateLimiter::availableIn($this->throttleKey($request));

        throw ValidationException::withMessages([
            'email' => __('auth_ui.throttled', ['seconds' => $seconds]),
        ]);
    }

    protected function throttleKey(Request $request): string
    {
        return Str::transliterate(Str::lower($request->input('email')).'|'.$request->ip());
    }
}
