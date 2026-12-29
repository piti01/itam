<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\CryptoKeyController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DocsController;
use App\Http\Controllers\LegalPageController;
use App\Http\Controllers\SettingsController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
|  Kern-Routen
|--------------------------------------------------------------------------
|  Fachliche Bereiche (Geräte, Etiketten, Verwaltung) bringen ihre Routen
|  selbst als Modul mit – siehe app/Modules/<Name>/routes.php.
*/

// Authentifizierung
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:10,1,login');

    /*
     * Mandantenspezifische Anmeldung, z. B. /login/musterstadt.
     * Eigene POST-Route, damit die Beschränkung auf Benutzer dieses
     * Mandanten an der Adresse hängt und nicht an einem Formularfeld.
     */
    Route::get('/login/{tenant:slug}', [LoginController::class, 'showForTenant'])->name('login.tenant');
    Route::post('/login/{tenant:slug}', [LoginController::class, 'store'])
        ->middleware('throttle:10,1,login')
        ->name('login.tenant.store');
});

Route::post('/logout', [LoginController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

// Rechtstexte – ohne Anmeldung erreichbar (Pflichtangaben)
Route::get('/rechtliches/{slug}', [LegalPageController::class, 'show'])
    ->whereIn('slug', ['impressum', 'datenschutz'])
    ->name('legal.show');

// Angemeldeter Bereich
Route::middleware('auth')->group(function () {

    // Pflege der Rechtstexte – nur Administratoren
    Route::middleware('admin')->group(function () {
        Route::get('/rechtstexte', [LegalPageController::class, 'index'])->name('legal.index');
        Route::get('/rechtstexte/{legalPage}', [LegalPageController::class, 'edit'])->name('legal.edit');
        Route::put('/rechtstexte/{legalPage}', [LegalPageController::class, 'update'])->name('legal.update');
    });

    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    // Nutzerdokumentation (Anleitung/Hilfe) – sprachabhängige Leseansicht.
    Route::get('/anleitung', [DocsController::class, 'show'])->name('docs.show');

    // Persönliche Einstellungen (z. B. Auflösung des Etikettendruckers)
    Route::get('/einstellungen', [SettingsController::class, 'edit'])->name('settings.edit');
    Route::put('/einstellungen', [SettingsController::class, 'update'])->name('settings.update');
    Route::put('/einstellungen/passwort', [SettingsController::class, 'updatePassword'])
        ->middleware('throttle:10,1,password')
        ->name('settings.password');

    // Clientseitige Produkt-Key-Verschlüsselung: verpacktes Master-Key-Material.
    Route::get('/krypto/schluessel', [CryptoKeyController::class, 'show'])->name('crypto.key.show');
    Route::post('/krypto/schluessel', [CryptoKeyController::class, 'store'])->name('crypto.key.store');
});
