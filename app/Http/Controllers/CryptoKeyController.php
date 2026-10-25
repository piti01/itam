<?php

namespace App\Http\Controllers;

use App\Models\UserCryptoKey;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Ausgabe und erstmalige Ablage des verpackten Master Keys für die
 * clientseitige Produkt-Key-Verschlüsselung.
 *
 * Der Server ist hier reiner Aufbewahrer: Er sieht nur den bereits im Browser
 * verpackten Master Key und die Ableitungsparameter, nie das Passwort oder den
 * Klartext-Master-Key. Das Neu-Verpacken bei Passwortwechsel läuft NICHT hier,
 * sondern gebündelt über SettingsController::updatePassword.
 */
class CryptoKeyController extends Controller
{
    /** Verpackten Master Key des angemeldeten Benutzers liefern (204, falls keiner). */
    public function show(Request $request): JsonResponse
    {
        $key = $request->user()->cryptoKey;

        if (! $key) {
            return response()->json(null, 204);
        }

        return response()->json($key->toClientPayload());
    }

    /**
     * Erstmalige Ablage des verpackten Master Keys (beim ersten Speichern eines
     * Produkt-Keys). Ein bereits vorhandener Schlüssel wird NICHT überschrieben:
     * Ein Ersetzen würde alle bestehenden Produkt-Key-Chiffrate unlesbar machen.
     * Ein legitimer Wechsel des Verpackungsschlüssels geschieht ausschließlich
     * beim Passwortwechsel.
     */
    public function store(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user->cryptoKey()->exists()) {
            return response()->json([
                'message' => __('crypto.key_exists'),
            ], 409);
        }

        $data = $request->validate([
            'wrapped_master_key' => ['required', 'string', 'max:2000'],
            'kdf_salt' => ['required', 'string', 'max:255'],
            'kdf_iterations' => ['required', 'integer', 'min:100000', 'max:5000000'],
            'kdf_algo' => ['required', 'string', 'max:32'],
            'scheme_version' => ['required', 'integer', 'min:1', 'max:255'],
        ]);

        $key = new UserCryptoKey($data);
        $key->user_id = $user->id;
        $key->save();

        return response()->json($key->toClientPayload(), 201);
    }
}
