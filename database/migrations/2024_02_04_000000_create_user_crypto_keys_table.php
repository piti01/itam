<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Krypto-Schlüsselmaterial je Benutzer für die clientseitige Verschlüsselung
 * von Produkt-Keys (Envelope-Verfahren).
 *
 *  - Der eigentliche Master Key (MK) wird NIE im Klartext gespeichert. Hier
 *    liegt nur der mit einem aus dem Login-Passwort abgeleiteten Schlüssel
 *    (PBKDF2) verpackte MK (`wrapped_master_key`).
 *  - Der Server kann den MK nicht entpacken – er kennt das Passwort nur als
 *    bcrypt-Hash (Einweg). Ein DB-Diebstahl liefert also weder Passwort noch
 *    Master Key noch Produkt-Key.
 *  - Ent-/Verschlüsselung passiert ausschließlich im Browser (siehe
 *    public/js/crypto.js).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_crypto_keys', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();

            // Base64: version(1) | iv(12) | ciphertext+GCM-Tag – der mit dem
            // passwort-abgeleiteten KEK verschlüsselte 256-bit-Master-Key.
            $table->text('wrapped_master_key');

            // Parameter der Schlüsselableitung (PBKDF2). Pro (Neu-)Verpackung
            // frisch, damit ein Passwortwechsel den Salt mitrotiert.
            $table->string('kdf_salt');                          // Base64, 16 Byte
            $table->unsignedInteger('kdf_iterations');           // z. B. 600000
            $table->string('kdf_algo', 32)->default('PBKDF2-SHA256');

            // Schema-Version des Blob-/Verfahrensformats für spätere Migration.
            $table->unsignedTinyInteger('scheme_version')->default(1);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_crypto_keys');
    }
};
