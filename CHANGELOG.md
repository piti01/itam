# Changelog

Versionen heißen nach dem Monat ihrer Veröffentlichung: `YYYY-MM`. Weitere Releases im selben Monat bekommen einen
Buchstaben: `2026-12`, `2026-12a`, `2026-12b`.

## Unveröffentlicht

## 2026-12c

**Oberfläche**

- „Neuer Benutzer“ steht ohne Pluszeichen auf der Schaltfläche und im Seitentitel.

**Für Betreiber**

- Update-Anleitung korrigiert: Alte Caches werden vor `composer install` gelöscht und das Eigentum danach noch einmal
  gesetzt. Sonst konnte nach dem Update jede Seite mit einem leeren Fehler 500 antworten.

## 2026-12b

**Sicherheit – bitte aktualisieren**

- Der Seeder vergibt kein bekanntes Standardpasswort mehr. Ohne `ADMIN_PASSWORD` erzeugt er ein Zufallspasswort und zeigt
  es einmal an; das Passwort eines bestehenden Administrators bleibt dann unverändert. **Wer mit dem alten
  Standardpasswort installiert hat, muss es jetzt ändern.**
- Texte aus Vorlagen konnten in der Vorschlagsliste der Formulare eigenes HTML einschleusen.
- Sicherheits-Header stehen jetzt auch auf Fehlerseiten und Weiterleitungen.
- Der Wechsel des eigenen Passworts ist auf zehn Versuche je Minute begrenzt.
- Globale Vorlagen können nicht mehr auf Kategorien einzelner Mandanten verweisen.
- Mandanten mit virtuellen Assets lassen sich nicht mehr löschen. Bisher verschwanden diese ohne Hinweis mit.

**Oberfläche**

- Ruhigeres, flaches Aussehen ohne Verläufe und Rundungen, mit hellerem Grau im Menü.
- Formulare für Geräte, virtuelle Assets und Einstellungen sind in Abschnitte gegliedert. Speichern bleibt beim Scrollen
  sichtbar, Abbrechen und Löschen stehen abgesetzt.
- Barrieren nach BITV 2.0 abgebaut: vollständige Bedienung mit der Tastatur, sichtbarer Fokus, Sprunglink zum Inhalt,
  beschriftete Filter und Felder, bessere Kontraste, nutzbar ab 320 px Breite.
- Filter senden bei Bedienung mit der Tastatur nicht mehr schon beim Blättern, sondern über „Filtern“.

**Behoben**

- Das Menü ist für Administratoren auch auf niedrigen Bildschirmen vollständig sichtbar, und der Cookie-Hinweis verdeckt
  Abmelden und Anleitung nicht mehr.
- Die Kästen auf der Detailseite enden unten bündig.
- Auf schmalen Bildschirmen lagen Schaltflächen der Detailseite außerhalb des sichtbaren Bereichs.
- Der nächtliche Befehl `virtual-assets:expire` lief wegen eines Syntaxfehlers nie. Beim ersten Lauf nach dem Update
  wechseln alle inzwischen abgelaufenen virtuellen Assets auf „ausgelaufen“.
- Das Recht „Supporteinträge anlegen“ wirkt: Es erlaubt Anlegen und Ändern im eigenen Mandanten. Löschen dürfen
  Mandanten-Administratoren und Administratoren.
- Vorschläge aus Vorlagen erscheinen auch für Benutzer mit dem Recht „Geräte verwalten“.
- Setzt ein Administrator ein neues Passwort, kann der Benutzer danach wieder Produkt-Keys speichern und sein Passwort
  selbst ändern. Der alte Schlüssel wird dabei gelöscht; die damit verschlüsselten Produkt-Keys waren schon bisher nicht
  mehr lesbar.
- Viele QR-Scans sperren nicht mehr die Anmeldung.
- Das Garantieende springt nicht mehr in den Folgemonat: 31.08. plus 6 Monate ergibt den 28.02. Der nächtliche Lauf
  korrigiert vorhandene Werte.
- Fehlerseiten bei leerem Kürzel eines Mandanten, bei bereits vergebener Inventar-Nummer und bei unvollständigen
  Einstellungen.

**Für Betreiber**

- **PHP 8.4.1 oder neuer ist Pflicht**, PHP 8.3 wird nicht mehr unterstützt. PHP vor dem Update der Anwendung anheben.
- Die Symfony-Pakete, auf denen Laravel aufbaut, wechseln von 7.4 auf 8.2.
- `DB_CONNECTION` in der `.env` muss `mariadb` lauten. Die Verbindung `mysql` gibt es nicht mehr.
- Die fünf Update-Migrationen vom Juli 2026 sind in die ursprünglichen Migrationen eingeflossen. **Vor dem Update** muss
  `php artisan migrate:status` alle Migrationen als „Ran“ zeigen, sonst zuerst mit dem alten Stand `migrate` ausführen.
  Neue Migrationen bringt diese Version nicht mit.
- `MAIL_*` und `QUEUE_CONNECTION` in der `.env` haben keine Funktion und können entfallen.
- In der nginx-Konfiguration `X-Frame-Options` auf `DENY` setzen, siehe [INSTALL.md](INSTALL.md).

## 2026-12a

**Sicherheit – bitte aktualisieren**

- Benutzer mit dem Recht „Geräte verwalten“ und Mandanten-Administratoren konnten Geräte bei fremden Mandanten anlegen
  und sahen im Formular die Namen aller Mandanten. Neue Geräte landen jetzt immer beim eigenen Mandanten.
- Ein neues Passwort beendet alle anderen Sitzungen des Benutzers, auch wenn ein Administrator es setzt.
- Benutzer deaktivierter Mandanten können sich nicht mehr anmelden, laufende Sitzungen enden. **Vor dem Update prüfen**,
  ob die richtigen Mandanten als aktiv markiert sind: Bisher hatte diese Einstellung keine Wirkung.

**Geändert**

- Mandanten-Administratoren und Benutzer mit dem Recht „Geräte verwalten“ pflegen jetzt auch virtuelle Assets ihres
  Mandanten. Löschen dürfen sie nur Mandanten-Administratoren und Administratoren.
- Mandanten-Administratoren können Geräte ihres Mandanten löschen.

## 2026-12

- Erste Veröffentlichung unter der GPLv3: Geräte und virtuelle Assets, Etiketten mit QR-Code, Garantie- und
  Support-Übersicht, Mandanten und Benutzer.
