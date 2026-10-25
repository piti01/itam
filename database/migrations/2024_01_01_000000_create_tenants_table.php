<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tenants', function (Blueprint $table) {
            $table->id();
            $table->string('name', 160);

            // Kundentyp fürs Etikett: 'company' → „Eigentum der …", 'private' → „Eigentum von …".
            $table->string('owner_type', 20)->default('company');

            // Eigenes Präfix der Inventarnummern, z. B. "KQTP" → KQTP-000123.
            // Eindeutig per Index; das Modell vergibt es beim Anlegen automatisch.
            $table->string('asset_tag_prefix', 12)->nullable()->unique();

            // Optionales Mandantenlogo für Login und Seitenleiste.
            $table->string('logo_path', 255)->nullable();

            $table->string('slug', 160)->unique();
            $table->string('contact_name', 160)->nullable();
            $table->string('contact_email', 200)->nullable();
            $table->string('phone', 60)->nullable();
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tenants');
    }
};
