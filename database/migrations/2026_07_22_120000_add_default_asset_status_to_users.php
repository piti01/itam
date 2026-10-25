<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Persönlicher Standard-Status neuer Geräte je Benutzer.
 *
 * NULL bedeutet „Systemstandard" (config/assetmanagement.php → default_status).
 * Nur wer sich unter „Einstellungen" bewusst einen anderen Wert wählt, bekommt
 * hier einen Eintrag.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('default_asset_status', 32)->nullable()->after('label_format');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('default_asset_status');
        });
    }
};
