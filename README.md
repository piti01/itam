# IT-Assetmanagement

[![CI](https://github.com/piti01/itam/actions/workflows/ci.yml/badge.svg)](https://github.com/piti01/itam/actions/workflows/ci.yml)

Schlankes, modulares und sicheres IT-Assetmanagement auf Basis von **Laravel** und
**MariaDB 12** (Galera-tauglich). Jedes Gerät erhält ein Etikett mit **QR-Code,
Artikelbeschreibung, Firmenname und Inventar-Nummer**. Der QR-Code öffnet nach dem
Login direkt die Detailseite des Geräts.

![Detailseite eines Geräts mit Menü, Stammdaten, verknüpfter Software und Notizen](.github/preview.webp)

* **Kunde**: sieht alle Geräte seines Mandanten samt aller Infos. Einzelrechte erlauben
  zusätzlich, Etiketten zu drucken oder Geräte und virtuelle Assets zu verwalten.
* **Mandanten-Administrator**: verwaltet Geräte, virtuelle Assets und
  Stammdaten des eigenen Mandanten.
* **Administrator**: sieht **alles** über alle Mandanten und darf unbegrenzt
  anlegen, bearbeiten und löschen.

---

## Architektur (schlanker Kern + Module)

```
app/
├─ Models/              Tenant, User, Asset, Category, Location
├─ Support/
│  ├─ Tenancy/          Mandantenfähigkeit (Scope, Trait, Manager)
│  └─ Modules/          Basisklasse für Module/Plugins
├─ Http/Middleware/     SetTenantContext, EnsureUserIsAdmin
├─ Policies/            Rechtevergabe (Admin = alles, Kunde = lesen)
└─ Modules/             ← Funktionsbereiche als eigenständige Plugins
   ├─ Assets/           Geräte, Etiketten/QR, Kategorien, Standorte
   ├─ VirtualAssets/    Software, Cloud, virtuelle Maschinen
   └─ Administration/   Mandanten, Benutzer
```

* **Mandantentrennung** erfolgt zentral über einen globalen Query-Scope
  (`TenantScope`). Jede Datenabfrage wird automatisch auf den Mandanten des
  angemeldeten Kunden eingeschränkt; Admins sehen alles. Fehlt der Kontext,
  liefert die Abfrage bewusst **nichts** zurück (Fail-Safe).
* **Module** werden in `config/assetmanagement.php` registriert. Ein neues
  Funktionsmodul wird ergänzt, ohne den Kern zu verändern; ein Modul lässt sich
  durch Auskommentieren deaktivieren.

---

## Sicherheit (eingebaut)

* Rollen- und Policy-basierte Autorisierung (`Gate::before` für Admin).
* Mandanten-Isolation per globalem Scope **und** zusätzlicher Policy-Prüfung.
* Login-Throttling (Rate-Limit), Session-Regeneration gegen Session-Fixation.
* Passwort-Hashing (bcrypt), Passwort-Mindestanforderungen (≥ 12 Zeichen,
  Groß-/Kleinschreibung, Zahlen und Sonderzeichen).
* CSRF-Schutz auf allen Formularen, sichere Cookies (`HttpOnly`, `Secure`,
  `SameSite=lax`) und verschlüsselte Sessions – **standardmäßig eingeschaltet**,
  Abschalten erfordert einen ausdrücklichen Eintrag in der `.env`.
* Sicherheits-Header via `.htaccess` (X-Frame-Options, nosniff, Referrer-Policy).
  Bei nginx müssen sie in der Serverkonfiguration gesetzt werden – siehe unten.
* Öffentliche Geräte-IDs sind nicht erratbare UUIDs (kein Durchzählen).
* Hochgeladene Mandantenlogos werden serverseitig **neu erzeugt** (Pixel
  dekodieren, als PNG neu schreiben). Unter dem Document-Root liegt damit nie
  die hochgeladene Datei selbst.
* Der Seeder legt **ausschließlich** den Administrator an – keine Demokonten
  mit bekannten Passwörtern.

---

> **Vollständige Anleitung für Debian 13** (nginx, PHP 8.4, MariaDB, TLS,
> Rechte, Backup, automatische Updates): siehe **[INSTALL.md](INSTALL.md)**.
> Der folgende Abschnitt ist die Kurzfassung.

## Voraussetzungen (Bare Metal)

* **PHP ≥ 8.4.1** mit Extensions: `pdo_mysql`, `mbstring`, `openssl`, `tokenizer`,
  `xml`, `ctype`, `json`, `bcmath`, `fileinfo`, `iconv`, `gd`.
  *(Der QR-Code wird als SVG erzeugt und braucht keine Bildbibliothek. `gd`
  wird ausschließlich benötigt, um hochgeladene Mandantenlogos neu zu
  enkodieren – `imagick` wird nicht gebraucht.)*
* **Composer 2**
* **MariaDB 12** (InnoDB)
* Webserver: **nginx + PHP-FPM** oder **Apache** (`mod_rewrite`)

---

## Abhängigkeiten

Bewusst kurz gehalten – jedes Paket ist Angriffsfläche und Wartungsaufwand.
Im Produktivbetrieb (`composer install --no-dev`) sind es genau zwei:

| Paket | Zweck |
|---|---|
| `laravel/framework` | Anwendungsgerüst |
| `bacon/bacon-qr-code` | QR-Code auf dem Etikett |

`bacon/bacon-qr-code` wird **direkt** angesprochen (siehe
`app/Modules/Assets/Support/AssetQr.php`), nicht über einen Laravel-Wrapper.
Die Bibliothek hat keinerlei Framework-Abhängigkeit und kann deshalb bei einem
künftigen Laravel-Upgrade nicht zum Hindernis werden.

### Framework-Version im Auge behalten

Laravel liefert für jede Hauptversion **zwei Jahre** Sicherheitsfixes. Danach
markiert Composer alle Versionen dieses Zweigs als verwundbar und verweigert die
Installation – zu Recht. Für eine Anwendung, die selten angefasst wird, ist das
der wichtigste wiederkehrende Termin überhaupt:

```bash
composer audit          # bekannte Schwachstellen in den Abhängigkeiten
composer outdated --direct
```

Aktuelle Fristen unter <https://laravel.com/docs/releases#support-policy>.
Einen Kalendereintrag ein halbes Jahr vor Ablauf setzen – dann bleibt Zeit für
das Upgrade, bevor die Installation blockiert.

> **`composer.lock` gehört ins Repository.** Ohne sie zieht jede Neuinstallation
> andere Paketversionen als die getesteten, und `composer install` verhält sich
> wie `composer update`.

---

## Installation

```bash
# 1) Abhängigkeiten installieren
composer install --no-dev --optimize-autoloader

# 2) Konfiguration anlegen
cp .env.example .env
php artisan key:generate
#   .env anpassen: APP_URL, COMPANY_NAME, DB_*
#   ADMIN_EMAIL und am besten auch ADMIN_PASSWORD setzen.

# 3) Datenbank in MariaDB anlegen
#   CREATE DATABASE assetmanagement CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
#   CREATE USER 'assetapp'@'localhost' IDENTIFIED BY '...';
#   GRANT ALL PRIVILEGES ON assetmanagement.* TO 'assetapp'@'localhost';

# 4) Tabellen migrieren
php artisan migrate

# 5) Administrator anlegen (liest ADMIN_EMAIL / ADMIN_PASSWORD aus der .env)
php artisan db:seed

# 6) Ablage für hochgeladene Mandantenlogos verknüpfen
php artisan storage:link

# 7) Für Produktion Caches aufbauen
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

### Erster Zugang

Der Seeder legt genau einen Benutzer an: den Administrator aus `ADMIN_EMAIL`
und `ADMIN_PASSWORD`. Ohne `ADMIN_EMAIL` heißt er `admin@example.de`, ohne
`ADMIN_PASSWORD` erzeugt der Seeder ein Zufallspasswort und zeigt es **einmal**
an. Ein erneuter Lauf ändert das Passwort nur, wenn `ADMIN_PASSWORD` gesetzt ist.

Mandanten, Benutzer und Geräte werden anschließend über die Oberfläche
angelegt. Demodaten bringt die Anwendung bewusst nicht mit.

---

## Webserver

### nginx (Document-Root = `public/`)

```nginx
server {
    listen 443 ssl;
    server_name assets.example.de;
    root /var/www/assetmanagement/public;

    ssl_certificate     /etc/ssl/.../fullchain.pem;
    ssl_certificate_key /etc/ssl/.../privkey.pem;

    index index.php;
    charset utf-8;

    # Version des Webservers nicht preisgeben
    server_tokens off;

    # Sicherheits-Header (bei Apache erledigt das public/.htaccess)
    add_header X-Content-Type-Options "nosniff"                 always;
    add_header X-Frame-Options        "DENY"                    always;
    add_header Referrer-Policy        "strict-origin-when-cross-origin" always;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        # PFLICHT: Ohne diese Zeile kann PHP bei gesetztem cgi.fix_pathinfo
        # auf eine andere Datei zurückfallen als die URL angibt – etwa auf
        # ein hochgeladenes Logo unter /storage.
        try_files $fastcgi_script_name =404;

        fastcgi_pass unix:/run/php/php8.4-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }

    # Unter /storage liegen ausschließlich hochgeladene Dateien – dort
    # darf unter keinen Umständen etwas ausgeführt werden.
    location ^~ /storage/ {
        location ~ \.php$ { return 404; }
    }

    location ~ /\.(?!well-known).* { deny all; }
}
```

Zusätzlich in der `php.ini` `expose_php = Off` setzen, damit PHP sich nicht
über den `X-Powered-By`-Header zu erkennen gibt.

Rechte: Der Webserver-Benutzer braucht Schreibzugriff auf `storage/` – und
**nur** dort. `bootstrap/cache/` beschreibt ausschließlich Artisan beim
Deployment; dort liegen PHP-Dateien, die bei jedem Request eingebunden werden,
und die dürfen für den Webserver nicht beschreibbar sein.

```bash
# Code gehört dem Deployment-Benutzer, www-data darf nur lesen
chown -R deploy:www-data .
find . -type d -exec chmod 750 {} \;
find . -type f -exec chmod 640 {} \;

# storage/ ist der einzige Baum, in den beide schreiben (acl-Paket nötig)
setfacl -R  -m u:www-data:rwX -m u:deploy:rwX storage
setfacl -dR -m u:www-data:rwX -m u:deploy:rwX storage
```

Artisan-Befehle laufen immer als Deployment-Benutzer, nie als `www-data`.
Einzelheiten und Prüfbefehle in [INSTALL.md](INSTALL.md), Schritt 6.

---

## Betrieb mit Galera (größerer Rollout)

Die App ist Galera-tauglich vorbereitet:

* **Alle Tabellen sind InnoDB und haben einen Primärschlüssel** – Pflicht für
  Galera-Write-Sets.
* In `.env` für mehrere App-Knoten auf gemeinsam genutzte Treiber umstellen
  (bereits Standard in `.env.example`):

  ```env
  SESSION_DRIVER=database
  CACHE_STORE=database
  ```

  So sind Sessions/Cache über alle App-Knoten hinweg konsistent (kein Sticky-
  Session-Zwang). Bei nur **einem** App-Knoten kann alternativ `file` verwendet
  werden.
* **Auto-Increment** funktioniert im Cluster über `auto_increment_increment` /
  `auto_increment_offset` (von Galera automatisch gesetzt). Die fachliche
  Inventar-Nummer (`asset_tag`) ist davon entkoppelt und über alle Knoten
  eindeutig.
* **Verbindung**: Die App gegen den lokalen Galera-Knoten oder einen
  Load-Balancer/Proxy (z. B. **MaxScale** oder **ProxySQL**) richten. Für
  geringste Konfliktwahrscheinlichkeit Schreibzugriffe auf einen primären Knoten
  leiten.
* Migrationen einmalig gegen **einen** Knoten ausführen.

---

## QR-Code & Etiketten

* Jeder QR-Code verweist auf `https://<APP_URL>/a/<uuid>`.
* Beim Scannen ohne Anmeldung leitet die App zur Login-Seite und danach
  **automatisch zum gescannten Gerät** weiter.
* Etikettendruck: **Inventar → Etiketten drucken** → Geräte auswählen → „Auswahl
  drucken". Einzeletiketten direkt aus der Geräteansicht.
* Auf dem Etikett: **Firmenname** (aus `COMPANY_NAME`), **Artikelbeschreibung**,
  **Inventar-Nummer** und der **QR-Code**.

---

## Eigenes Modul hinzufügen

1. Ordner `app/Modules/<Name>/` mit `routes.php`, `Controllers/`, `Views/` und
   einem `…ServiceProvider extends App\Support\Modules\ModuleProvider` anlegen.
2. Provider in `config/assetmanagement.php → modules` eintragen.
3. Navigation über die Methode `navigation()` des Providers melden – fertig.

---

## Entwicklung

```bash
composer install     # mit dev-Paketen
php artisan test     # SQLite im Speicher, braucht keine .env
```

Die CI führt die Tests bei jedem Push auf `main` und jedem Pull Request aus, mit PHP 8.4 und
8.5, jeweils gegen SQLite und MariaDB. Dazu prüft sie die Abhängigkeiten auf
bekannte Schwachstellen.

Abhängigkeiten auflisten, aktualisieren und testen: `.github/dependencies.sh list`, `update` und
`check`. Dependabot öffnet dafür auch Pull Requests, die dieselbe Prüfung durchlaufen.

Regeln für Änderungen am Code, auch für Coding-Agenten, stehen in [AGENTS.md](AGENTS.md).

### Releases

Versionen heißen nach dem Monat, weitere im selben Monat bekommen einen Buchstaben:
`2026-12`, `2026-12a`, `2026-12b`.

1. `.github/release.sh next` nennt die nächste Version.
2. Im [CHANGELOG.md](CHANGELOG.md) unter `## Unveröffentlicht` die Überschrift `## <Version>`
   einfügen, sodass die Einträge darunter stehen.
3. Nach `main` pushen. Sind alle Tests grün, legt die CI Tag und GitHub-Release an.

Ohne eingecheckte `composer.lock` verweigert die CI das Release.

---

## Sicherheitslücken melden

Bitte nicht als öffentliches Issue, siehe [SECURITY.md](SECURITY.md).

---

## Lizenz

[GNU General Public License v3.0](LICENSE) oder später (`GPL-3.0-or-later`). Ohne Gewährleistung.
