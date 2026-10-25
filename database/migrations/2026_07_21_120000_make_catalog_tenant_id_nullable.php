<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Geteilte Stammdaten global machen.
 *
 * Kategorien, Standorte, Garantieformen und Vorlagen bekommen eine nullbare
 * tenant_id: NULL bedeutet ab jetzt „global" – vom System-Admin gepflegt und
 * für jeden Mandanten nutzbar (siehe GlobalOrTenantScope). Bestehende
 * Datensätze behalten ihre tenant_id und bleiben damit mandanteneigen.
 *
 * Der Fremdschlüssel bleibt bestehen; nur die NOT-NULL-Bedingung entfällt. Ein
 * globaler Datensatz (tenant_id NULL) wird beim Löschen eines Mandanten nicht
 * mit gelöscht.
 */
return new class extends Migration
{
    /** @var list<string> */
    private array $tables = ['categories', 'locations', 'warranty_types', 'asset_templates'];

    public function up(): void
    {
        foreach ($this->tables as $table) {
            Schema::table($table, function (Blueprint $t) {
                $t->unsignedBigInteger('tenant_id')->nullable()->change();
            });
        }
    }

    public function down(): void
    {
        // Achtung: schlägt fehl, solange globale Datensätze (tenant_id NULL)
        // existieren – diese müssten vorher einem Mandanten zugeordnet werden.
        foreach ($this->tables as $table) {
            Schema::table($table, function (Blueprint $t) {
                $t->unsignedBigInteger('tenant_id')->nullable(false)->change();
            });
        }
    }
};
