# Sicherheit

## Sicherheitslücken melden

Bitte **nicht** als öffentliches Issue, sondern privat über GitHub: *Security → Report a vulnerability*. Hilfreich sind
die Version (Tag oder Commit), die Schritte zum Nachvollziehen und die mögliche Auswirkung. Bitte keine echten
Zugangsdaten oder Kundendaten mitschicken.

## Unterstützte Versionen

Korrekturen erscheinen nur als neues Release. Unterstützt wird jeweils die neueste Version, siehe
[CHANGELOG.md](CHANGELOG.md).

## Was geschützt wird und wie

| Thema | Maßnahme |
|---|---|
| Mandantentrennung | Globaler Query-Scope auf jeder Abfrage, ohne Kontext kein Ergebnis; zusätzlich Policies je Datensatz |
| Rechte | Rollen Administrator, Mandanten-Administrator und Kunde, dazu Einzelrechte; geprüft auf dem Server |
| Anmeldung | Rate-Limit, neue Session-ID nach dem Login, bcrypt, Passwörter ab 12 Zeichen mit allen Zeichenklassen |
| Sitzungen | Verschlüsselt, Cookies `HttpOnly`, `Secure` und `SameSite=lax`; ein neues Passwort oder ein deaktivierter Mandant beendet sie |
| Skripte im Browser | Content-Security-Policy ohne `unsafe-inline` für Skripte, Nonce je Anfrage, Subresource Integrity, keine fremden Server |
| Rechtstexte | HTML wird über eine Positivliste gefiltert |
| Logo-Uploads | Bilder werden neu enkodiert, der Webserver führt unter `/storage` nichts aus |
| Produkt-Keys | Verschlüsselung im Browser (AES-GCM); der Server speichert nur Chiffrat |
| QR-Codes | Enthalten nur eine zufällige UUID; Gerätedaten gibt es erst nach der Anmeldung |
| Lieferkette | Zwei Laufzeitpakete, `composer audit` in der CI, Actions auf Commits festgelegt, minimale Token-Rechte |

## Grenzen

- Die Verschlüsselung der Produkt-Keys schützt gestohlene Datenbanken und Backups, nicht vor einem übernommenen Server,
  der verändertes JavaScript ausliefert.
- Administratoren sehen und ändern die Daten aller Mandanten. Es gibt keine Zwei-Faktor-Anmeldung.
- Hinter einem Reverse-Proxy oder Load-Balancer sieht die Anwendung nur dessen Adresse: Das Login-Limit gilt dann für
  alle gemeinsam. Vorgesehen ist der direkte Betrieb hinter nginx oder Apache.
- Die CSP erlaubt noch Inline-Styles.
- Die Sicherheit des Betriebs hängt von der Installation ab: Rechte, TLS, Updates und Backups beschreibt
  [INSTALL.md](INSTALL.md).
