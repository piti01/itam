# Hinweise für Coding-Agenten

Mandantenfähiges IT-Assetmanagement mit QR-Etiketten: PHP ab 8.3, Laravel 13, MariaDB. Oberfläche aus Blade, einer
CSS-Datei und einfachem JavaScript, ohne Build-Schritt. Code-Kommentare, Dokumentation und Commits sind auf Deutsch.

## Befehle

```bash
composer install                              # mit dev-Paketen
php artisan test                              # SQLite im Speicher, braucht keine .env
php artisan test --filter=AssetAccessTest
composer validate --strict && composer audit
```

Die CI führt die Tests mit PHP 8.3 und 8.4 aus, jeweils gegen SQLite und MariaDB.

## Skills

- `.claude/skills/release` – Version bestimmen, Changelog abschließen, veröffentlichen
- `.claude/skills/dependencies` – Pakete, PHP und Actions prüfen und aktualisieren

## Aufbau

| Pfad | Aufgabe |
|---|---|
| `app/Modules/<Name>/` | Funktionsbereiche mit eigenen Routen, Controllern, Views und Migrationen |
| `app/Support/Tenancy/` | Mandantentrennung: Scopes, Traits, `TenantManager` |
| `app/Support/` | Kleine Helfer: CSP-Nonce, HTML-Filter, Bild-Enkodierung, SRI |
| `app/Policies/` | Rechte je Modell, registriert in `AuthServiceProvider` |
| `config/assetmanagement.php` | Module, Status, Typen und Etikettenformate |
| `config/security.php` | CSP und Sicherheits-Header |
| `lang/de`, `lang/en` | Alle Texte der Oberfläche |
| `resources/views/docs/` | Anleitung für Benutzer, deutsch und englisch |
| `public/js`, `public/css` | Werden so ausgeliefert, wie sie sind |

## Regeln

1. **Schlank bleiben.** Die einfachste Lösung, die funktioniert. Keine Abstraktion auf Vorrat, kein toter Code.
2. **Keine neuen Abhängigkeiten** ohne Rückfrage. Erst PHP und Laravel ausschöpfen. Kein npm, kein CDN.
3. **Mandantentrennung nie umgehen.** Modelle mit Mandantendaten nutzen `BelongsToTenant`, geteilte Stammdaten
   `BelongsToTenantOrGlobal`. `withoutTenantScope()` und `withoutGlobalScopes()` nur begründet. Fremdschlüssel aus
   Formularen gegen den Mandanten prüfen.
4. **Rechte auf dem Server prüfen**, per Policy oder Gate und zusätzlich zur Route. Ausblenden im View genügt nicht.
5. **Eingaben validieren, Ausgaben escapen.** `{!! !!}` nur für Inhalte, die `HtmlSanitizer` gefiltert oder die Anwendung
   selbst erzeugt hat. Kein SQL aus Werten zusammensetzen.
6. **CSP nicht aufweichen.** Keine `on…`-Attribute, sondern `data-…` und `public/js/app.js`. Unvermeidbare
   Inline-Skripte tragen `@cspNonce`, eingebundene Dateien `@integrity`.
7. **Produkt-Keys bleiben im Browser.** Klartext, Passwort und Master Key gehen nie an den Server und nie ins Log.
8. **`env()` nur in `config/`.** Mit gespeichertem Config-Cache liefert es sonst `null`.
9. **Migrationen** laufen auf MariaDB und SQLite, jede Tabelle hat einen Primärschlüssel (Galera). Veröffentlichte
   Migrationen nicht ändern, sondern eine neue anlegen.
10. **Texte immer in `lang/de` und `lang/en`.** Ändert sich die Bedienung, auch die Anleitung in beiden Sprachen.
11. **Tests gehören dazu.** Jede neue Route bekommt einen Test, dass Unbefugte und fremde Mandanten abgewiesen werden,
    jede Fehlerkorrektur einen, der den Fehler zeigt.

## Vor dem Abschluss

- `php artisan test` ist grün. Konnte etwas nicht ausgeführt werden, das offen sagen.
- Merkt ein Benutzer oder Betreiber die Änderung, steht sie im `CHANGELOG.md` unter `## Unveröffentlicht`.
- Neue `.env`-Werte stehen in `.env.example`, neue Installationsschritte in `INSTALL.md`.
- Keine Zugangsdaten und keine echten Kundendaten einchecken. Committen, pushen und veröffentlichen nur auf Wunsch.
