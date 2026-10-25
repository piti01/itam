<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Verknüpfung Hardware ↔ virtuelles Asset (n:m).
 *
 * Ein Software-Asset (z. B. eine Windows-Server-Lizenz) kann auf mehreren
 * Geräten laufen; ein Gerät kann mehrere Software-/Cloud-Assets tragen.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('asset_virtual_asset', function (Blueprint $table) {
            $table->id();
            $table->foreignId('asset_id')->constrained('assets')->cascadeOnDelete();
            $table->foreignId('virtual_asset_id')->constrained('virtual_assets')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['asset_id', 'virtual_asset_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('asset_virtual_asset');
    }
};
