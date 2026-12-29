<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Garantie-/Supportformen als Vorlage, global oder je Mandant.
 *
 * Beispiele: „24 Monate Vor-Ort-Austausch", „5 Jahre Mission Critical 4 Std.".
 * Wird vor der assets-Tabelle angelegt, damit deren
 * Fremdschlüssel warranty_type_id sofort greifen kann.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('warranty_types', function (Blueprint $table) {
            $table->id();
            // NULL = global: für jeden Mandanten nutzbar (siehe GlobalOrTenantScope).
            $table->foreignId('tenant_id')->nullable()->constrained('tenants')->cascadeOnDelete();
            $table->string('name', 160);
            $table->string('description', 255)->nullable();
            $table->unsignedSmallInteger('validity_months')->nullable(); // NULL = kein Garantieende berechnen
            $table->timestamps();

            $table->unique(['tenant_id', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('warranty_types');
    }
};
