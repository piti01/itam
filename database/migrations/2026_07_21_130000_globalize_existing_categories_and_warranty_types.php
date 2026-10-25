<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Einmalige Datenumstellung (vom Nutzer beauftragt, 2026-07-21):
 *
 * Alle bisher mandanteneigenen Kategorien und Garantieformen werden auf
 * „global" (tenant_id = NULL) gesetzt, damit sie ab sofort jedem Mandanten zur
 * Verfügung stehen. Vorlagen und Standorte bleiben bewusst ausgenommen und
 * damit mandanteneigen.
 *
 * Bewusst OHNE Zusammenführung: Jede vorhandene Zeile bleibt erhalten (gleiche
 * id), es wird nur tenant_id genullt. Gleichnamige Einträge mehrerer Mandanten
 * werden dadurch zu mehreren gleichnamigen globalen Einträgen – bei Bedarf im
 * UI manuell aufräumen. Geräte-Verweise (assets.category_id,
 * assets.warranty_type_id) zeigen unverändert auf dieselben, nun globalen
 * Zeilen und bleiben damit gültig.
 *
 * Läuft nur einmal (Migrations-Verlauf) und trifft daher genau den zum
 * Ausrollzeitpunkt bestehenden Bestand.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Nur echte mandanteneigene Zeilen anfassen; bereits globale bleiben, wie sie sind.
        DB::table('categories')->whereNotNull('tenant_id')->update(['tenant_id' => null]);
        DB::table('warranty_types')->whereNotNull('tenant_id')->update(['tenant_id' => null]);
    }

    public function down(): void
    {
        // Nicht umkehrbar: die ursprüngliche Mandantenzuordnung ist nach dem
        // Nullen unwiederbringlich verloren. Bewusst als No-Op belassen.
    }
};
