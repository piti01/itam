<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Persönliche Einstellungen des angemeldeten Benutzers.
 *
 * Bewusst im Kern (nicht im Administration-Modul): jeder Benutzer pflegt
 * hier seine eigenen Vorgaben, unabhängig von seiner Rolle.
 */
class SettingsController extends Controller
{
    public function edit()
    {
        return view('settings.edit', [
            'user' => auth()->user(),
            'dpiOptions' => User::LABEL_DPI_OPTIONS,
            'formats' => config('assetmanagement.label_formats'),
            'locales' => config('assetmanagement.locales'),
            'statuses' => config('assetmanagement.statuses'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'label_dpi' => ['nullable', Rule::in(array_keys(User::LABEL_DPI_OPTIONS))],
            'label_format' => ['nullable', Rule::in(array_keys(config('assetmanagement.label_formats')))],
            'default_asset_status' => ['nullable', Rule::in(array_keys(config('assetmanagement.statuses')))],
            'locale' => ['nullable', Rule::in(array_keys(config('assetmanagement.locales')))],
        ]);

        $user = auth()->user();
        $user->label_dpi = $data['label_dpi'] ?: null;
        $user->label_format = $data['label_format'] ?: null;
        $user->default_asset_status = $data['default_asset_status'] ?: null;
        $user->locale = $data['locale'] ?: null;
        $user->save();

        return redirect()->route('settings.edit')->with('status', __('settings.saved'));
    }

    /**
     * Eigenes Passwort ändern.
     *
     * Das aktuelle Passwort wird mit abgefragt (Regel current_password):
     * So kann eine unbeaufsichtigte Sitzung nicht dazu genutzt werden,
     * den Zugang zu übernehmen.
     *
     * Hat der Benutzer verschlüsselte Produkt-Keys, muss der Browser den
     * Master Key neu verpacken (mit dem aus dem neuen Passwort abgeleiteten
     * Schlüssel) und die neue Hülle mitschicken. Der Server tauscht dann in
     * einer Transaktion Passwort-Hash UND verpackten Master Key gemeinsam aus,
     * damit die Keys nach dem Wechsel weiter lesbar bleiben. Das eigentliche
     * Ent-/Verpacken passiert im Browser – der Server sieht den Master Key nie.
     */
    public function updatePassword(Request $request): RedirectResponse
    {
        $user = auth()->user();
        $hasCryptoKey = $user->cryptoKey()->exists();

        // Nur verlangen, wenn überhaupt Schlüsselmaterial existiert.
        $rewrapRule = $hasCryptoKey ? 'required' : 'nullable';

        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => User::passwordRules(),
            'wrapped_master_key' => [$rewrapRule, 'string', 'max:2000'],
            'kdf_salt' => [$rewrapRule, 'string', 'max:255'],
            'kdf_iterations' => [$rewrapRule, 'integer', 'min:100000', 'max:5000000'],
            'kdf_algo' => [$rewrapRule, 'string', 'max:32'],
            'scheme_version' => [$rewrapRule, 'integer', 'min:1', 'max:255'],
        ]);

        DB::transaction(function () use ($user, $data, $hasCryptoKey) {
            $user->password = $data['password'];
            $user->save();

            if ($hasCryptoKey) {
                $user->cryptoKey()->update([
                    'wrapped_master_key' => $data['wrapped_master_key'],
                    'kdf_salt' => $data['kdf_salt'],
                    'kdf_iterations' => $data['kdf_iterations'],
                    'kdf_algo' => $data['kdf_algo'],
                    'scheme_version' => $data['scheme_version'],
                ]);
            }
        });

        // Bestehende Sitzungen mit dem alten Passwort entwerten.
        auth()->logoutOtherDevices($data['password']);

        return redirect()->route('settings.edit')->with('status', __('settings.password_saved'));
    }
}
