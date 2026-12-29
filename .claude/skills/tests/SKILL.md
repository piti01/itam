---
name: tests
description: Tests für das IT-Assetmanagement schreiben und prüfen, ob sie etwas taugen. Verwenden bei jeder neuen Funktion, Route oder Fehlerkorrektur und bei der Frage, was noch ungetestet ist.
---

# Tests

Jede Ergänzung und jede Korrektur bekommt einen Test. Getestet wird Verhalten über HTTP oder Artisan, nicht die
Umsetzung im Inneren. Wenige aussagekräftige Tests sind besser als viele, die dasselbe prüfen.

| Änderung | Was der Test zeigt |
|---|---|
| Fehlerkorrektur | Den Fehler: Er schlägt ohne die Korrektur fehl |
| Neue Route | Gast, Benutzer ohne Recht und fremder Mandant werden abgewiesen, der Berechtigte kommt durch |
| Neues Formularfeld | Ungültiges wird abgelehnt, IDs fremder Mandanten ebenso |
| Neuer Artisan-Befehl | Er läuft und ändert nur, was er soll |
| Regel für den Quelltext | Ein Muster in `SourceRulesTest` |

1. Passende Datei in `tests/Feature` suchen, sonst eine neue anlegen. `tests/TestCase.php` liefert `admin()`,
   `tenantAdminFor()` und `customerFor()` mit Einzelrechten.
2. Bei Ablehnungen auch prüfen, dass die Datenbank unverändert ist, und gültige Daten senden – sonst schlägt nur die
   Validierung an.
3. Gegenprobe: Korrektur kurz zurücknehmen, der Test muss rot werden.
4. `php artisan test`. Die CI wiederholt alles mit MariaDB; was nur dort gilt, auf SQLite überspringen und begründen.

Keine Tests für Laravel selbst, für reine Texte oder für Aussehen.
