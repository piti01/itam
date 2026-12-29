---
name: release
description: Ein Release des IT-Assetmanagements vorbereiten und veröffentlichen. Verwenden, wenn eine neue Version, ein Release oder ein Tag gewünscht ist oder geprüft werden soll, ob das Projekt bereit dafür ist.
---

# Release

Versionen heißen `YYYY-MM`, weitere im selben Monat `YYYY-MMa`, `YYYY-MMb` usw. Tag und GitHub-Release legt
ausschließlich die CI an (`.github/workflows/ci.yml`), sobald auf `main` eine neue Version im `CHANGELOG.md` steht und
alle Tests grün sind. Nie von Hand taggen.

1. `git fetch --tags`. Der Arbeitsbaum muss sauber sein.
2. Abhängigkeiten mit dem Skill `dependencies` prüfen. `composer.lock` muss eingecheckt sein.
3. `git log <letzter Tag>..HEAD` mit `## Unveröffentlicht` im `CHANGELOG.md` vergleichen. Ergänzen, was Benutzer oder
   Betreiber merken, neue Migrationen und `.env`-Werte ausdrücklich nennen.
4. Version bestimmen: `.github/release.sh next`. Unter `## Unveröffentlicht` die Überschrift `## <Version>` einfügen,
   sodass die Einträge darunter stehen und `## Unveröffentlicht` leer bleibt.
5. Prüfen: `.github/release.sh pending` nennt die Version, `.github/release.sh notes <Version>` die Notizen.
   `php artisan test` läuft durch.
6. Version und Notizen zeigen. **Erst nach Zustimmung** als `Release <Version>` committen und nach `main` pushen: Der
   Push veröffentlicht.
7. CI-Lauf ansehen (`gh run list`) und das Ergebnis melden.

Schlägt etwas fehl, die Ursache beheben. Veröffentlichte Tags nie verschieben oder löschen, sondern die nächste Version
herausgeben.
