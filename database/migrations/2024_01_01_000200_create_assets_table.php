<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('category_id')->nullable()->constrained('categories')->nullOnDelete();
            $table->foreignId('location_id')->nullable()->constrained('locations')->nullOnDelete();

            $table->string('asset_tag', 64)->nullable()->unique();   // Nummer auf dem Etikett
            $table->uuid('public_id')->unique();                     // Ziel des QR-Codes

            $table->string('name', 255);                             // Artikelbeschreibung
            $table->string('manufacturer', 255)->nullable();
            $table->string('model', 255)->nullable();
            $table->string('serial_number', 255)->nullable();
            $table->string('status', 20)->default('in_stock')->index();
            $table->string('assigned_to', 255)->nullable();

            $table->date('purchase_date')->nullable();
            $table->date('warranty_until')->nullable();

            // Garantie-/Supportform (Vorlage). nullOnDelete: beim Löschen der
            // Vorlage verliert das Gerät nur die Zuordnung.
            $table->foreignId('warranty_type_id')->nullable()
                ->constrained('warranty_types')->nullOnDelete();

            $table->decimal('purchase_price', 10, 2)->nullable();

            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'status']);
            $table->index(['tenant_id', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assets');
    }
};
