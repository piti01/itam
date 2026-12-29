<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            // NULL = global: für jeden Mandanten nutzbar (siehe GlobalOrTenantScope).
            $table->foreignId('tenant_id')->nullable()->constrained('tenants')->cascadeOnDelete();
            $table->string('name', 120);

            // Sichtbarkeitsgruppe: gilt die Kategorie für Hardware, für virtuelle
            // Assets oder für beides.
            $table->string('type', 20)->default('hardware')->index(); // hardware|virtual|both

            $table->timestamps();

            $table->unique(['tenant_id', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('categories');
    }
};
