<?php

use App\Modules\VirtualAssets\Controllers\VirtualAssetController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
|  Modul: Virtuelle Assets (Software, Cloud, sonstige)
|--------------------------------------------------------------------------
|  Vorlagen sind mit den Geräte-Vorlagen zu einer gemeinsamen Verwaltung
|  verschmolzen (siehe templates.* im Assets-Modul).
*/

Route::middleware(['web', 'auth'])->group(function () {

    // Liste & Detail – für Kunden (lesend) und Admins.
    Route::get('/virtuelle-assets', [VirtualAssetController::class, 'index'])->name('virtual-assets.index');
    Route::get('/virtuelle-assets/{virtualAsset}', [VirtualAssetController::class, 'show'])->name('virtual-assets.show');

    // Schreibende Aktionen – nur „Geräte verwalten". Wer was bei welchem
    // Mandanten ändern oder löschen darf, prüft zusätzlich die Policy.
    Route::middleware('can:manage-assets')->group(function () {
        Route::get('/virtuelle-assets-neu', [VirtualAssetController::class, 'create'])->name('virtual-assets.create');
        Route::post('/virtuelle-assets', [VirtualAssetController::class, 'store'])->name('virtual-assets.store');
        Route::get('/virtuelle-assets/{virtualAsset}/bearbeiten', [VirtualAssetController::class, 'edit'])->name('virtual-assets.edit');
        Route::put('/virtuelle-assets/{virtualAsset}', [VirtualAssetController::class, 'update'])->name('virtual-assets.update');
        Route::delete('/virtuelle-assets/{virtualAsset}', [VirtualAssetController::class, 'destroy'])->name('virtual-assets.destroy');
    });
});
