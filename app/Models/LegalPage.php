<?php

namespace App\Models;

use App\Support\HtmlSanitizer;
use Illuminate\Database\Eloquent\Model;

/**
 * Rechtstext (Impressum, Datenschutzerklärung) – je Sprache ein Datensatz.
 *
 * Der Inhalt wird beim Speichern gefiltert, nicht erst bei der Ausgabe –
 * so liegt garantiert nichts Ausführbares in der Datenbank.
 */
class LegalPage extends Model
{
    public const SLUG_IMPRINT = 'impressum';

    public const SLUG_PRIVACY = 'datenschutz';

    protected $fillable = [
        'slug',
        'locale',
        'title',
        'content',
    ];

    /** Inhalt beim Setzen auf reine Textauszeichnung reduzieren. */
    public function setContentAttribute(?string $value): void
    {
        $this->attributes['content'] = HtmlSanitizer::clean($value);
    }

    /**
     * Fassung in der gewünschten Sprache, sonst in der Rückfallsprache.
     *
     * So bleibt die Seite erreichbar, auch wenn eine Übersetzung noch fehlt.
     */
    public static function resolve(string $slug, ?string $locale = null): ?self
    {
        $locale ??= app()->getLocale();

        return static::where('slug', $slug)->where('locale', $locale)->first()
            ?? static::where('slug', $slug)->where('locale', config('app.fallback_locale'))->first()
            ?? static::where('slug', $slug)->first();
    }

    public function url(): string
    {
        return route('legal.show', $this->slug);
    }

    /** Beschriftung der Sprache für die Verwaltungsoberfläche. */
    public function localeLabel(): string
    {
        return config("assetmanagement.locales.{$this->locale}", $this->locale);
    }
}
