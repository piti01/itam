<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Gemeinsame Vorlagen für Hardware- und virtuelle Assets. Der `type` steuert,
 * welche Felder eine Vorlage sinnvoll füllt (Hardware: manufacturer/model,
 * virtuell: publisher/version).
 */
return new class extends Migration
{
    public function up(): void
    {
        // Auf früher/abweichend aufgesetzten Servern existiert die Tabelle bereits,
        // ihre Migration wurde aber nie verbucht (Lücke im migrations-Verlauf).
        // Idempotent überspringen, damit migrate den Stand nur nachträgt.
        if (Schema::hasTable('asset_templates')) {
            return;
        }

        Schema::create('asset_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('category_id')->nullable()->constrained('categories')->nullOnDelete();

            $table->string('type', 20)->default('hardware')->index(); // hardware|software|cloud|instance|virtual
            $table->string('name', 191);
            $table->string('manufacturer', 255)->nullable();  // Hardware
            $table->string('model', 255)->nullable();         // Hardware
            $table->string('publisher', 255)->nullable();     // virtuell
            $table->string('version', 100)->nullable();       // virtuell

            $table->timestamps();

            // Ein Name je Mandant und Typ – erlaubt gleichnamige Vorlagen
            // unterschiedlicher Art (z. B. eine Hardware- und eine Software-Vorlage).
            $table->unique(['tenant_id', 'type', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('asset_templates');
    }
};
