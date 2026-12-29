<?php

use App\Modules\Assets\Controllers\AssetController;
use App\Modules\Assets\Controllers\CategoryController;
use App\Modules\Assets\Controllers\LabelController;
use App\Modules\Assets\Controllers\LocationController;
use App\Modules\Assets\Controllers\SupportController;
use App\Modules\Assets\Controllers\SupportEventController;
use App\Modules\Assets\Controllers\TemplateController;
use App\Modules\Assets\Controllers\WarrantyTypeController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
|  Modul: Assets (Geräte, Etiketten, Kategorien, Standorte)
|--------------------------------------------------------------------------
*/

/*
 * QR-Code-Ziel: /a/{uuid}
 *
 * Bewusst ohne auth-Middleware: Nur so lässt sich vor der Anmeldung
 * ermitteln, zu welchem Mandanten das Gerät gehört, um auf dessen
 * Anmeldeseite weiterzuleiten. Die Route gibt selbst keine Gerätedaten
 * preis – sie leitet ausschließlich weiter.
 *
 * Die Mengenbegrenzung ist nötig, weil hier als einziger Stelle der
 * Anwendung ein nicht angemeldeter Aufruf eine Session anlegt (das Ziel
 * wird für die Weiterleitung nach dem Login gemerkt). Ohne Begrenzung
 * ließe sich die sessions-Tabelle von außen beliebig füllen. Der eigene
 * Zähler („scan") verhindert, dass Scans die Anmeldeversuche aufbrauchen.
 */
Route::middleware(['web', 'throttle:30,1,scan'])->group(function () {
    Route::get('/a/{publicId}', [AssetController::class, 'scan'])->name('assets.scan');
});

Route::middleware(['web', 'auth'])->group(function () {

    // Geräteliste & Detail – für Kunden (lesend) und Admins.
    Route::get('/geraete', [AssetController::class, 'index'])->name('assets.index');
    Route::get('/geraete/{asset}', [AssetController::class, 'show'])->name('assets.show');

    // Support-Auslauf-Übersicht – Kunde + Admin.
    Route::get('/support', [SupportController::class, 'index'])->name('support.index');

    /*
     * Geräte anlegen/bearbeiten (inkl. Duplizieren): nicht mehr nur globale
     * Admins, sondern auch Mandanten-Admins und Benutzer mit dem Einzelrecht
     * „Geräte verwalten" (Gate `manage-assets`). Die Policies im Controller
     * prüfen zusätzlich die Mandantenzugehörigkeit je Gerät.
     */
    Route::middleware('can:manage-assets')->group(function () {
        Route::get('/geraete-neu', [AssetController::class, 'create'])->name('assets.create');
        Route::post('/geraete', [AssetController::class, 'store'])->name('assets.store');
        Route::get('/geraete/{asset}/bearbeiten', [AssetController::class, 'edit'])->name('assets.edit');
        Route::put('/geraete/{asset}', [AssetController::class, 'update'])->name('assets.update');

        // Löschen dürfen laut Policy nur Mandanten- und globale Administratoren.
        Route::delete('/geraete/{asset}', [AssetController::class, 'destroy'])->name('assets.destroy');

        // Autofill aus Vorlagen für das Anlege-Formular
        Route::get('/vorlagen/suche', [TemplateController::class, 'suggest'])->name('templates.suggest');

        // Interne Bemerkungen (inline auf der Geräteseite)
        Route::put('/geraete/{asset}/notizen', [AssetController::class, 'updateNotes'])->name('assets.notes');
    });

    // Supporthistorie: Einzelrecht „Supporteinträge anlegen". Löschen dürfen laut
    // Policy nur Mandanten- und globale Administratoren.
    Route::middleware('can:manage-support')->group(function () {
        Route::post('/geraete/{asset}/support', [SupportEventController::class, 'store'])->name('support-events.store');
        Route::put('/support-eintraege/{supportEvent}', [SupportEventController::class, 'update'])->name('support-events.update');
        Route::delete('/support-eintraege/{supportEvent}', [SupportEventController::class, 'destroy'])->name('support-events.destroy');
    });

    /*
     * Geteilte Stammdaten (Vorlagen, Kategorien, Standorte, Garantieformen).
     *
     * Bewusst NICHT auf globale Admins beschränkt: Auch Mandanten-Admins
     * pflegen ihre eigenen Stammdaten (Gate `manage-master-data`). Wer was
     * anlegen, ändern oder löschen darf, entscheiden zusätzlich die Policies –
     * global (tenant_id NULL) angelegte Einträge sind für Mandanten-Admins
     * sichtbar/nutzbar, aber nicht änderbar (nur der System-Admin).
     */
    Route::middleware('can:manage-master-data')->group(function () {
        // Vorlagen (Autofill, Hardware + virtuell)
        Route::resource('vorlagen', TemplateController::class)
            ->except(['show'])
            ->parameters(['vorlagen' => 'assetTemplate'])
            ->names('templates');

        // Kategorien & Standorte
        Route::resource('categories', CategoryController::class)
            ->except(['show'])
            ->parameters(['categories' => 'category']);
        Route::resource('locations', LocationController::class)
            ->except(['show'])
            ->parameters(['locations' => 'location']);

        // Garantie-/Supportformen
        Route::resource('garantieformen', WarrantyTypeController::class)
            ->except(['show'])
            ->parameters(['garantieformen' => 'warrantyType'])
            ->names('warranty-types');
    });

    // Etiketten / Sticker
    Route::get('/etiketten', [LabelController::class, 'index'])->name('labels.index');
    Route::get('/etiketten/drucken', [LabelController::class, 'sheet'])->name('labels.sheet');
    Route::get('/etiketten/zpl', [LabelController::class, 'zpl'])->name('labels.zpl');
    Route::get('/geraete/{asset}/etikett', [LabelController::class, 'single'])->name('labels.single');
});
