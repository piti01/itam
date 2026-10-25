<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Rechtstexte (Impressum, Datenschutz) je Sprache: ein Datensatz je Kombination
 * aus Seite und Sprache.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('legal_pages', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 40);
            $table->string('locale', 5)->default('de');
            $table->string('title', 160);
            $table->longText('content')->nullable();
            $table->timestamps();

            $table->unique(['slug', 'locale']);
        });

        // Pflichtseiten in Deutsch und Englisch anlegen, damit sofort etwas
        // zum Verlinken und Bearbeiten vorhanden ist.
        $now = now();
        $rows = [
            ['impressum', 'de', 'Impressum', '<p>Hier den Impressumstext hinterlegen.</p>'],
            ['datenschutz', 'de', 'Datenschutzerklärung', '<p>Hier die Datenschutzerklärung hinterlegen.</p>'],
            ['impressum', 'en', 'Imprint', '<p>Add the imprint text here.</p>'],
            ['datenschutz', 'en', 'Privacy policy', '<p>Add the privacy policy here.</p>'],
        ];

        foreach ($rows as [$slug, $locale, $title, $content]) {
            DB::table('legal_pages')->insert([
                'slug' => $slug,
                'locale' => $locale,
                'title' => $title,
                'content' => $content,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('legal_pages');
    }
};
