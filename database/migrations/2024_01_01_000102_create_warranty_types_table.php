<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Garantie-/Supportformen als Vorlage je Mandant.
 *
 * Beispiele: „24 Monate Vor-Ort-Austausch", „5 Jahre Mission Critical 4 Std.".
 * Bewusst mandantenfähig: Die vereinbarten Servicestufen unterscheiden sich
 * von Kunde zu Kunde. Wird vor der assets-Tabelle angelegt, damit deren
 * Fremdschlüssel warranty_type_id sofort greifen kann.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Auf früher/abweichend aufgesetzten Servern existiert die Tabelle bereits,
        // ihre Migration wurde aber nie verbucht (Lücke im migrations-Verlauf).
        // Idempotent überspringen, damit migrate den Stand nur nachträgt.
        if (Schema::hasTable('warranty_types')) {
            return;
        }

        Schema::create('warranty_types', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('name', 160);
            $table->string('description', 255)->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('warranty_types');
    }
};
