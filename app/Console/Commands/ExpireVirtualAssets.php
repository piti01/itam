<?php

namespace App\Console\Commands;

use App\Models\VirtualAsset;
use Illuminate\Console\Command;

/**
 * Setzt virtuelle Assets nach erreichtem EOL-/Ablaufdatum auf den Status
 * „ausgelaufen".
 *
 * Beim Speichern erledigt das bereits das saving-Event (VirtualAsset::booted →
 * applyEolStatus). Dieser Befehl ist der zeitgesteuerte Nachzug: Ein Asset läuft
 * aus, ohne dass es jemand speichert – erst der Ablauf des Datums macht es
 * ausgelaufen. Täglich eingeplant, beliebig oft gefahrlos wiederholbar.
 *
 * „Ausgemustert" bleibt unangetastet (bewusster Endzustand), bereits
 * „ausgelaufene" werden übersprungen. Einbahnstraße wie im Model beschrieben:
 * ein späteres Verlängern reaktiviert nicht automatisch.
 */
class ExpireVirtualAssets extends Command
{
    protected $signature = 'virtual-assets:expire';

    protected $description = 'Setzt virtuelle Assets nach erreichtem EOL automatisch auf „ausgelaufen".';

    public function handle(): int
    {
        $updated = 0;

        VirtualAsset::withoutGlobalScopes()
            ->whereNotNull('expires_on')
            ->where('expires_on', '<=', now())
            ->whereNotIn('status', ['expired', 'retired'])
            ->chunkById(500, function ($assets) use (&$updated) {
                foreach ($assets as $asset) {
                    $asset->applyEolStatus();

                    if ($asset->isDirty('status')) {
                        $asset->saveQuietly();
                        $updated++;
                    }
                }
            });

        $this->info("Virtuelle Assets auf „ausgelaufen“ gesetzt: {$updated}.");

        return self::SUCCESS;
    }
}
