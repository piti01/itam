<?php

namespace App\Console\Commands;

use App\Models\Asset;
use Illuminate\Console\Command;

/**
 * Schreibt das zwischengespeicherte Garantie-/Support-Ende (assets.warranty_until)
 * für alle Geräte neu.
 *
 * Regulär hält das schon das saving-Event des Geräts sowie das saved-Event der
 * Garantieform aktuell. Dieser Befehl ist die Selbstheilung: er fängt Datensätze,
 * die außerhalb der Anwendung verändert wurden (Direktimport, DB-Eingriff), und
 * kann gefahrlos beliebig oft laufen. Eingeplant als täglicher Lauf – der Wert
 * selbst ist zeitlich stabil, daher genügt das völlig.
 */
class RefreshWarrantyUntil extends Command
{
    protected $signature = 'assets:refresh-warranty-until';

    protected $description = 'Berechnet das zwischengespeicherte Garantie-/Support-Ende aller Geräte neu.';

    public function handle(): int
    {
        $updated = 0;

        Asset::withoutGlobalScopes()->chunkById(500, function ($assets) use (&$updated) {
            foreach ($assets as $asset) {
                $asset->warranty_until = $asset->computeWarrantyUntil();

                if ($asset->isDirty('warranty_until')) {
                    $asset->saveQuietly();
                    $updated++;
                }
            }
        });

        $this->info("Garantie-/Support-Ende aktualisiert: {$updated} Gerät(e).");

        return self::SUCCESS;
    }
}
