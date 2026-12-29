# Oberfläche

Regeln für alles, was Benutzer sehen und bedienen. Sie gelten für jede Änderung an Views, CSS und JavaScript.

## Haltung

Die Anwendung ist ein Werkzeug für Unternehmen, die ihre Assets einfach und verlässlich verwalten wollen. Wer sie
täglich benutzt, soll nichts neu suchen müssen und durch nichts abgelenkt werden.

- **Beständig vor neu.** Was seinen Platz hat, behält ihn. Anordnung nur auf ausdrücklichen Wunsch ändern.
- **Eckig und flach.** Keine Rundungen, Verläufe, Glanzeffekte, Animationen oder Zierelemente.
- **Farbe bedeutet etwas.** Sonst ist sie grau.
- **Text statt Icons.** Schaltflächen und Menüpunkte tragen Wörter.

## Anordnung

| Bereich | Regel |
|---|---|
| Rahmen | Menü links, Titel oben links, Aktionen oben rechts |
| Menü | Auch als Administrator bei 640 px Fensterhöhe ohne Scrollen sichtbar. Reicht es nicht, scrollt nur die Liste; Abmelden und Anleitung bleiben stehen |
| Liste | Filterzeile, darunter die Tabelle. Ein Klick auf die Zeile öffnet den Eintrag |
| Detailseite | Links Stammdaten, rechts Verknüpfungen und Notizen, darunter die Historie |
| Formular | Zwei Spalten, lange Felder über beide. Lange Formulare in Abschnitten (`.form-section`): Überschrift links, Felder rechts |
| Formularende | `.form-actions` als letzte Zeile, in gegliederten Formularen auf breiten Bildschirmen beim Scrollen sichtbar: Speichern links, Abbrechen rechts |
| Aktionen | Eine Hauptaktion in Grün, weitere umrandet und als `.btn-group` verbunden, Löschen zuletzt, rot umrandet und mit `.actions-apart` abgesetzt |
| Kästen nebeneinander | Enden unten bündig, der letzte Kasten einer Spalte füllt den Rest |
| Bis 880 px Breite | Eine Spalte, Menü zum Aufklappen, Aktionen brechen um |

## Bausteine

Alles steht in `public/css/app.css`. Vorhandene Klassen verwenden, keine neuen `style`-Attribute und keine Farbwerte
außerhalb von `:root`.

- **Farben:** `--accent` für Hauptaktion und Auswahl, `--ink` bis `--ink-4` für Text, `--line` für Trennlinien,
  `--line-field` für Feldränder.
- **Status:** `badge-green` in Ordnung, `badge-info` neutraler Zustand, `badge-warn` Aufmerksamkeit nötig,
  `badge-danger` Problem, `badge-gray` beendet. Typen und Rollen sind kein Status und immer `badge-gray`.
- **Schatten** nur bei dem, was über der Seite liegt: Dialog, Vorschlagsliste, aufgeklapptes Menü, Cookie-Hinweis.
- **Schrift:** Systemschrift, normale Groß- und Kleinschreibung, Zahlen in Tabellenspalten mit `num`.
- **Etiketten** (`.sticker`) sind Druckvorlagen mit eigenen Maßen, gespiegelt in `AssetZpl`. Von Änderungen an der
  Oberfläche ausnehmen.

## BITV 2.0

**Jede neue Entwicklung und jede Änderung an der Oberfläche muss die BITV 2.0 erfüllen.** Maßstab ist die EN 301 549, für
Webseiten also WCAG 2.1 in den Stufen A und AA. Eine Änderung, die eine Barriere schafft, ist nicht fertig.

### Beim Entwickeln

- **Aufbau:** eine `h1` je Seite (kommt aus `@section('title')`), darunter keine Ebene überspringen, Inhalt in `main`.
- **Felder:** jedes hat ein `label` mit `for` oder ein `aria-label`. Ein Platzhalter ersetzt keine Beschriftung.
  Hinweise als `.hint` und Fehler als `.error` ins selbe `.field`; `app.js` verbindet sie mit dem Feld.
- **Tastatur:** Alles geht ohne Maus, in sinnvoller Reihenfolge und mit sichtbarem Fokus. Eine Zeile mit `data-href`
  enthält zusätzlich einen Link auf dieselbe Adresse.
- **Keine Überraschungen:** `data-autosubmit` nur zusammen mit einer Schaltfläche zum Absenden.
- **Kontrast:** Text mindestens 4,5:1, Feldränder und Fokusrahmen 3:1. Neue Farbpaare in `AccessibilityTest` aufnehmen.
- **Nie nur Farbe:** Status und Fehler stehen immer auch als Text da, Links im Fließtext sind unterstrichen.
- **Vergrößern:** Bei 320 px Breite und bei 200 % Zoom geht nichts verloren. Nur Tabellen dürfen seitlich scrollen.
- **Meldungen:** `role="status"` für Bestätigungen, `role="alert"` für Fehler.
- **Dialoge:** Beschriftung, Fokus bleibt darin, Escape schließt, danach kehrt der Fokus zurück.
- **Sprache:** alle Texte, auch `aria-label`, in `lang/de` und `lang/en`.

### Prüfen

Automatisch: `php artisan test --filter=AccessibilityTest`. Der Test ruft jede Seite auf und meldet fehlende Seiten;
neue Seiten in `pages()` eintragen. Er findet nur einen Teil der Barrieren. Deshalb von Hand:

1. Die geänderte Seite nur mit Tabulator, Enter, Pfeiltasten und Escape bedienen.
2. Auf 320 px Breite und bei 200 % Zoom ansehen, dazu als Administrator bei 640 px Höhe.
3. Mit einem Screenreader anhören (VoiceOver oder NVDA), wenn neue Bedienelemente dazukommen.

Was nicht geprüft wurde, in der Zusammenfassung nennen.

Danach die Vorschau der README neu rendern: `php .github/preview.php`.

### Pflichten des Betreibers

Öffentliche Stellen brauchen zusätzlich eine Erklärung zur Barrierefreiheit mit Rückmeldemöglichkeit und, je nach Stelle,
Angaben in Leichter Sprache und Gebärdensprache. Das liefert die Anwendung nicht. Die Rechtstexte pflegt der Betreiber und
ist auch für deren Barrierefreiheit verantwortlich.
