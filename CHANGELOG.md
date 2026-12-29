# Changelog

Versionen heißen nach dem Monat ihrer Veröffentlichung: `YYYY-MM`. Weitere Releases im selben Monat bekommen einen
Buchstaben: `2026-12`, `2026-12a`, `2026-12b`.

## Unveröffentlicht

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
