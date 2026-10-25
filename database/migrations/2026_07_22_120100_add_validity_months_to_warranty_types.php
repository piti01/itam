<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Gültigkeitsdauer (in Monaten) je Garantieform-Vorlage.
 *
 * Ist ein Wert hinterlegt, füllt das Geräteformular „Garantie bis" beim
 * Auswählen der Garantieform automatisch aus (Kaufdatum bzw. heute + Dauer).
 * NULL = keine automatische Berechnung.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('warranty_types', function (Blueprint $table) {
            $table->unsignedSmallInteger('validity_months')->nullable()->after('description');
        });
    }

    public function down(): void
    {
        Schema::table('warranty_types', function (Blueprint $table) {
            $table->dropColumn('validity_months');
        });
    }
};
