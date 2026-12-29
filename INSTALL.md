# Installation auf Debian 13 (Trixie)

Schritt-für-Schritt-Anleitung für einen einzelnen Bare-Metal- oder VM-Server mit
**Debian 13**, **nginx**, **PHP 8.4 (FPM)** und **MariaDB**.

Angenommen wird durchgehend:

| Platzhalter | Beispielwert |
|---|---|
| Domain | `assets.example.de` |
| Installationspfad | `/var/www/assetmanagement` |
| Datenbank | `assetmanagement` |
| DB-Benutzer | `assetapp` |
| Systembenutzer (Eigentümer des Codes) | `deploy` |
| Webserver-Benutzer | `www-data` |

Alle Befehle laufen als `root` bzw. mit `sudo`, sofern nicht anders vermerkt.

> **Voraussetzung:** Ein DNS-A/AAAA-Record für `assets.example.de` zeigt bereits
> auf den Server. Ohne ihn schlägt die Zertifikatsausstellung in Schritt 10 fehl.

---

## 1. Grundsystem vorbereiten

```bash
apt update && apt full-upgrade -y
apt install -y ca-certificates curl gnupg git unzip acl
timedatectl set-timezone Europe/Berlin
```

Systembenutzer anlegen, dem der Anwendungscode gehört. Bewusst **nicht**
`www-data`: Der Webserver soll den Code lesen, aber nicht überschreiben können.

```bash
adduser --system --group --home /var/www/assetmanagement --shell /bin/bash deploy
```

---

## 2. nginx und PHP 8.4 installieren

Debian 13 liefert PHP 8.4 direkt mit — ein Fremd-Repository (Sury o. ä.) ist
nicht nötig und wäre für eine selten gewartete Installation nur eine zusätzliche
Abhängigkeit.

```bash
apt install -y nginx \
  php8.4-fpm php8.4-cli \
  php8.4-mysql php8.4-mbstring php8.4-xml php8.4-bcmath \
  php8.4-gd php8.4-curl php8.4-zip
```

Die übrigen von der Anwendung benötigten Erweiterungen (`openssl`, `tokenizer`,
`ctype`, `json`, `fileinfo`, `iconv`) sind in Debians `php8.4-common`/`-cli`
bereits enthalten.

Kontrolle:

```bash
php -v
php -m | grep -E '^(pdo_mysql|mbstring|openssl|tokenizer|xml|ctype|json|bcmath|fileinfo|iconv|gd)$' | sort
```

Es müssen alle elf Zeilen erscheinen. `gd` wird gebraucht, um hochgeladene
Mandantenlogos neu zu enkodieren.

### Composer

```bash
curl -sS https://getcomposer.org/installer -o /tmp/composer-setup.php
php /tmp/composer-setup.php --install-dir=/usr/local/bin --filename=composer
rm /tmp/composer-setup.php
composer --version
```

---

## 3. MariaDB installieren

Hier gibt es eine Entscheidung zu treffen.

### Variante A — MariaDB aus Debian (empfohlen)

Debian 13 liefert **MariaDB 11.8 LTS**. Für eine Anwendung, die selten gewartet
wird, ist das die deutlich robustere Wahl: Sicherheitsupdates kommen über
`unattended-upgrades` (Schritt 13) automatisch mit, ohne dass jemand ein
Fremd-Repository im Auge behalten muss.

```bash
apt install -y mariadb-server
```

### Variante B — MariaDB 12 aus dem Hersteller-Repository

Nur nötig, wenn ausdrücklich Version 12 gefordert ist. MariaDB 12 ist in Debian 13
nicht enthalten.

```bash
# Aktuelle Versionsnummer vorher auf https://mariadb.org/download/ prüfen.
curl -LsSO https://r.mariadb.com/downloads/mariadb_repo_setup
# Vor dem Ausführen ansehen – das Skript trägt ein Fremd-Repository ein:
less mariadb_repo_setup
bash mariadb_repo_setup --mariadb-server-version="mariadb-12.0"
rm mariadb_repo_setup

apt update && apt install -y mariadb-server
```

> **Zum Abwägen:** Das Einrichtungsskript ungesehen nach `bash` zu leiten, ist
> genau die Art von Abkürzung, die man sich bei einer Sicherheitsinstallation
> nicht leisten sollte — daher das `less` dazwischen. Und: Ein
> Fremd-Repository bedeutet, dass Datenbank-Sicherheitsupdates **nicht** über
> Debians normale Update-Kette laufen. Wer nicht regelmäßig hineinsieht, fährt
> mit Variante A sicherer.

### Absichern (beide Varianten)

```bash
mariadb-secure-installation
```

Beantworten: root-Passwort setzen (bzw. unix_socket-Authentifizierung
beibehalten), anonyme Benutzer entfernen, root-Remote-Login verbieten,
Testdatenbank entfernen, Rechte neu laden — jeweils **Ja**.

MariaDB soll ausschließlich lokal lauschen:

```bash
# /etc/mysql/mariadb.conf.d/50-server.cnf  →  bind-address = 127.0.0.1
grep -n '^bind-address' /etc/mysql/mariadb.conf.d/50-server.cnf
systemctl restart mariadb
```

---

## 4. Datenbank und Datenbankbenutzer anlegen

```bash
mariadb -u root -p
```

```sql
CREATE DATABASE assetmanagement CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'assetapp'@'localhost' IDENTIFIED BY 'HIER-EIN-LANGES-ZUFALLSPASSWORT';
GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, INDEX, DROP, REFERENCES
  ON assetmanagement.* TO 'assetapp'@'localhost';
FLUSH PRIVILEGES;
EXIT;
```

Passwort erzeugen z. B. mit `openssl rand -base64 32`.

> Bewusst kein `GRANT ALL`: Der Anwendungsbenutzer braucht weder `FILE` noch
> `SUPER` noch Rechte an anderen Datenbanken. `CREATE`/`ALTER`/`DROP` bleiben
> nötig, weil `php artisan migrate` das Schema verwaltet.

---

## 5. PHP-FPM konfigurieren und härten

```bash
nano /etc/php/8.4/fpm/php.ini
```

Folgende Werte setzen:

```ini
; PHP nicht über den X-Powered-By-Header zu erkennen geben
expose_php = Off

; Fehler ins Log, niemals in die Antwort
display_errors = Off
display_startup_errors = Off
log_errors = On

; Pfad-Rückfall abschalten (zweite Absicherung zur nginx-Regel in Schritt 9)
cgi.fix_pathinfo = 0

; Reicht für Logo-Uploads (die Anwendung begrenzt zusätzlich auf 1 MB)
upload_max_filesize = 4M
post_max_size = 8M
memory_limit = 256M

; Sitzungs-Cookies (die Anwendung setzt eigene Werte, das hier ist der Boden)
session.cookie_httponly = 1
session.cookie_secure = 1
session.cookie_samesite = "Lax"

; OPcache für den Produktivbetrieb
opcache.enable = 1
opcache.validate_timestamps = 0
```

Dieselben Werte für `display_errors`, `expose_php` und `cgi.fix_pathinfo` auch in
`/etc/php/8.4/cli/php.ini` setzen (dort `opcache.validate_timestamps` **nicht**
auf 0 — sonst greifen Artisan-Befehle auf veralteten Code zu).

> `opcache.validate_timestamps = 0` bedeutet: Nach jedem Code-Update muss
> `systemctl reload php8.4-fpm` laufen (siehe Schritt 16). Dafür entfällt bei
> jedem Request die Datei-Prüfung.

```bash
systemctl restart php8.4-fpm
systemctl enable php8.4-fpm
```

---

## 6. Anwendung ausrollen

```bash
cd /var/www
git clone <REPO-URL> assetmanagement     # oder Archiv entpacken
chown -R deploy:deploy /var/www/assetmanagement

sudo -u deploy composer install \
  --no-dev --optimize-autoloader \
  --working-dir=/var/www/assetmanagement
```

> **Meldet Composer `No composer.lock file present`**, dann wurde die Datei nie
> ins Repository aufgenommen. Dann installiert Composer nicht die getesteten,
> sondern die jeweils neuesten Paketversionen. Richtig ist: einmal auf einer
> Arbeitsumgebung `composer update` laufen lassen, die Anwendung testen und die
> entstandene `composer.lock` einchecken. Auf dem Server läuft danach nur noch
> `composer install`.

> **Bricht Composer mit `affected by security advisories` ab**, ist die
> eingetragene Framework-Version am Ende ihres Supportzeitraums angekommen.
> Das ist kein Installationsproblem, sondern eine Sicherheitsmeldung: Diese
> Version bekommt keine Patches mehr. Die Advisories **nicht** über
> `policy.advisories.ignore-id` übergehen, sondern auf eine unterstützte
> Hauptversion wechseln (siehe README, Abschnitt *Abhängigkeiten*).

### Rechte setzen

Das ist der sicherheitsrelevante Teil. Zwei Benutzer schreiben in dieses
Verzeichnis, und zwar an unterschiedlichen Stellen:

| Verzeichnis | schreibt | Grund |
|---|---|---|
| Anwendungscode | nur `deploy` | `www-data` darf **nie** Code ändern können |
| `bootstrap/cache/` | nur `deploy` | wird ausschließlich von Artisan geschrieben |
| `storage/` | `deploy` **und** `www-data` | Logs, kompilierte Views und Uploads entstehen zur Laufzeit |

Warum `bootstrap/cache/` für den Webserver schreibgeschützt bleibt: Dort liegt
mit `config.php` eine PHP-Datei, die bei **jedem** Request eingebunden wird.
Wäre sie für `www-data` beschreibbar, hätte ein kompromittierter
Webserver-Prozess einen direkten und dauerhaften Weg, eigenen Code auszuführen.
Zur Laufzeit schreibt Laravel dort nichts — nur `config:cache`, `route:cache`
und `composer install` tun das, und die laufen als `deploy`.

```bash
apt install -y acl
cd /var/www/assetmanagement

# Grundzustand: alles gehört deploy, www-data darf nur lesen
chown -R deploy:www-data .
find . -type d -exec chmod 750 {} \;
find . -type f -exec chmod 640 {} \;
chmod 750 artisan

# storage/ ist der einzige Baum, in den beide schreiben.
# Die zweite Zeile (-d = "default") sorgt dafür, dass auch später
# angelegte Dateien und Verzeichnisse die Rechte erben.
setfacl -R  -m u:www-data:rwX -m u:deploy:rwX storage
setfacl -dR -m u:www-data:rwX -m u:deploy:rwX storage
```

Kontrolle:

```bash
cd /var/www/assetmanagement
w() { sudo -u "$1" test -w "$2" && echo ja || echo nein; }

printf '%-32s %-6s %s\n' "PRUEFUNG" "IST" "SOLL"
printf '%-32s %-6s %s\n' "www-data -> storage/logs"      "$(w www-data storage/logs)"      "ja"
printf '%-32s %-6s %s\n' "www-data -> storage/app/public" "$(w www-data storage/app/public)" "ja"
printf '%-32s %-6s %s\n' "www-data -> bootstrap/cache"   "$(w www-data bootstrap/cache)"   "nein"
printf '%-32s %-6s %s\n' "www-data -> app (Code)"        "$(w www-data app)"               "nein"
printf '%-32s %-6s %s\n' "deploy   -> bootstrap/cache"   "$(w deploy bootstrap/cache)"     "ja"
printf '%-32s %-6s %s\n' "deploy   -> storage/logs"      "$(w deploy storage/logs)"        "ja"
```

**IST muss in jeder Zeile mit SOLL übereinstimmen.** Weicht eine Zeile ab, unten
im Abschnitt *Fehlersuche* nachsehen — nicht den ausführenden Benutzer wechseln.

> Die Prüfung ist bewusst so gebaut, dass sie für jede Zeile eine Antwort
> ausgibt. Ein `test -w … && echo "FEHLER"` schweigt im Erfolgsfall und ist
> damit nicht von einem Befehl zu unterscheiden, der gar nicht gelaufen ist.
> (Nebenbei: Ein `!` in doppelten Anführungszeichen löst in interaktivem Bash
> die History-Expansion aus – `event not found` – und der Befehl läuft nie.)

> **Ein einfaches `chown -R www-data:www-data storage bootstrap/cache` reicht
> hier nicht.** Danach kann `deploy` in beiden Bäumen nicht mehr schreiben, und
> `php artisan config:cache` scheitert mit *„Permission denied"*. Wer dann
> ersatzweise alle Artisan-Befehle als `www-data` ausführt, macht genau die
> Verzeichnisse für den Webserver beschreibbar, die es nicht sein sollen.

---

## 7. Konfiguration (`.env`)

```bash
sudo -u deploy cp .env.example .env
sudo -u deploy php artisan key:generate
nano .env
chown deploy:www-data .env && chmod 640 .env
```

Mindestens anzupassen:

```env
APP_ENV=production
APP_DEBUG=false
APP_URL=https://assets.example.de

COMPANY_NAME="Fam. Pohl IT-Service"

# Administrator-Zugang – VOR dem Seeding in Schritt 8 setzen!
ADMIN_NAME="Administrator"
ADMIN_EMAIL=admin@example.de
ADMIN_PASSWORD=            # langes Zufallspasswort, min. 12 Zeichen,
                           # Groß-/Kleinschreibung, Zahlen und Sonderzeichen

DB_CONNECTION=mariadb
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=assetmanagement
DB_USERNAME=assetapp
DB_PASSWORD=<Passwort aus Schritt 4>
```

> **`APP_DEBUG=false` ist nicht verhandelbar.** Bei `true` liefert jede
> Ausnahme einen vollständigen Stacktrace samt Konfigurationswerten — inklusive
> Datenbankpasswort — an den Browser des Aufrufers aus.

---

## 8. Datenbank füllen und Anwendung vorbereiten

**Reihenfolge beachten.** `config:cache` muss *nach* dem Seeding laufen: Sobald
die Konfiguration zwischengespeichert ist, liest Laravel die `.env` nicht mehr
direkt ein.

```bash
cd /var/www/assetmanagement

sudo -u deploy php artisan migrate --force
sudo -u deploy php artisan db:seed --force      # legt NUR den Administrator an
sudo -u deploy php artisan storage:link         # für die Mandantenlogos

sudo -u deploy php artisan config:cache
sudo -u deploy php artisan route:cache
sudo -u deploy php artisan view:cache
```

Der Seeder gibt die angelegte Administrator-Adresse aus. War `ADMIN_PASSWORD`
leer, erzeugt er ein Zufallspasswort und zeigt es **nur dieses eine Mal** an —
jetzt notieren. Verloren? `ADMIN_PASSWORD` setzen und `db:seed --force` erneut
ausführen; ohne den Wert bleibt das Passwort eines bestehenden Kontos unberührt.

Alle Artisan-Befehle laufen als `deploy` — nie als `www-data`. Schlägt einer
davon mit *„Permission denied"* fehl, stimmen die Rechte aus Schritt 6 nicht;
dort nachsehen statt den Benutzer zu wechseln.

Nach `storage:link` die Upload-Ablage prüfen. Ein `chown` ist hier **nicht**
nötig — die ACL aus Schritt 6 vererbt sich auf neu angelegte Verzeichnisse:

```bash
ls -ld storage/app/public public/storage
getfacl storage/app/public | grep -E 'www-data|deploy'
```

Danach die Rechteprüfung aus Schritt 6 erneut laufen lassen — jetzt existiert
`storage/app/public` und die entsprechende Zeile ist aussagekräftig.

---

## 9. nginx konfigurieren

Zunächst ein reiner HTTP-Block, damit die Zertifikatsausstellung funktioniert:

```bash
nano /etc/nginx/sites-available/assetmanagement
```

```nginx
server {
    listen 80;
    listen [::]:80;
    server_name assets.example.de;
    root /var/www/assetmanagement/public;

    location ^~ /.well-known/acme-challenge/ { allow all; }
    location / { return 301 https://$host$request_uri; }
}
```

```bash
ln -s /etc/nginx/sites-available/assetmanagement /etc/nginx/sites-enabled/
rm -f /etc/nginx/sites-enabled/default
nginx -t && systemctl reload nginx
```

---

## 10. TLS-Zertifikat

```bash
apt install -y certbot
certbot certonly --webroot -w /var/www/assetmanagement/public \
  -d assets.example.de --agree-tos -m technik@example.de --no-eff-email
```

Anschließend die Serverkonfiguration auf die endgültige Fassung bringen:

```bash
nano /etc/nginx/sites-available/assetmanagement
```

```nginx
# HTTP → HTTPS
server {
    listen 80;
    listen [::]:80;
    server_name assets.example.de;

    location ^~ /.well-known/acme-challenge/ {
        root /var/www/assetmanagement/public;
        allow all;
    }
    location / { return 301 https://$host$request_uri; }
}

server {
    listen 443 ssl;
    listen [::]:443 ssl;
    http2 on;
    server_name assets.example.de;
    root /var/www/assetmanagement/public;

    ssl_certificate     /etc/letsencrypt/live/assets.example.de/fullchain.pem;
    ssl_certificate_key /etc/letsencrypt/live/assets.example.de/privkey.pem;
    ssl_protocols       TLSv1.2 TLSv1.3;
    ssl_prefer_server_ciphers off;
    ssl_session_cache   shared:SSL:10m;
    ssl_session_timeout 1d;

    index index.php;
    charset utf-8;

    # nginx-Version nicht preisgeben
    server_tokens off;

    client_max_body_size 4m;

    # Sicherheits-Header
    add_header X-Content-Type-Options "nosniff"                       always;
    add_header X-Frame-Options        "DENY"                          always;
    add_header Referrer-Policy        "strict-origin-when-cross-origin" always;
    add_header Strict-Transport-Security "max-age=31536000; includeSubDomains" always;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        # PFLICHT: Ohne diese Zeile kann PHP auf eine andere Datei
        # zurückfallen als die URL angibt – etwa auf ein hochgeladenes Logo.
        try_files $fastcgi_script_name =404;

        fastcgi_pass unix:/run/php/php8.4-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        fastcgi_hide_header X-Powered-By;
        include fastcgi_params;
    }

    # Unter /storage liegen ausschließlich hochgeladene Dateien –
    # dort darf unter keinen Umständen etwas ausgeführt werden.
    location ^~ /storage/ {
        location ~ \.php$ { return 404; }
    }

    # Punktdateien (.env, .git, …) sind nie auszuliefern
    location ~ /\.(?!well-known).* { deny all; }
}
```

```bash
nginx -t && systemctl reload nginx
```

Automatische Verlängerung prüfen (certbot legt den Timer selbst an):

```bash
systemctl list-timers | grep certbot
certbot renew --dry-run
```

---

## 11. Firewall

```bash
apt install -y ufw
ufw default deny incoming
ufw default allow outgoing
ufw allow OpenSSH
ufw allow 'Nginx Full'
ufw enable
ufw status verbose
```

---

## 12. Prüfen

```bash
cd /var/www/assetmanagement

# Syntaxprüfung des gesamten Anwendungscodes
find app config database routes -name '*.php' -exec php -l {} \; | grep -v 'No syntax errors'

# Testsuite (benötigt die dev-Abhängigkeiten)
sudo -u deploy composer install --working-dir=/var/www/assetmanagement
sudo -u deploy php artisan test
sudo -u deploy composer install --no-dev --optimize-autoloader \
  --working-dir=/var/www/assetmanagement

# Bekannte Schwachstellen in den Abhängigkeiten
sudo -u deploy composer audit --working-dir=/var/www/assetmanagement
```

Anschließend im Browser:

1. `https://assets.example.de` aufrufen → Anmeldeseite erscheint.
2. Mit `ADMIN_EMAIL` / `ADMIN_PASSWORD` anmelden.
3. **Passwort sofort ändern** unter *Einstellungen*.
4. Ersten Mandanten anlegen, Logo hochladen, Gerät anlegen, Etikett drucken.

Header und Verhalten gegenprüfen:

```bash
curl -sI https://assets.example.de/login | grep -iE 'x-frame|x-content|referrer|strict-transport|x-powered|server'
curl -sI https://assets.example.de/.env          # muss 403/404 liefern
curl -sI https://assets.example.de/up            # muss 404 liefern
curl -sI https://assets.example.de/storage/foo.php  # muss 404 liefern
```

Erwartet: die drei Sicherheits-Header plus HSTS sind gesetzt, `X-Powered-By`
fehlt, `Server` nennt keine Version, und alle drei Prüf-URLs liefern 403/404.

---

## 13. Automatische Sicherheitsupdates

Der wichtigste Punkt für eine Installation, die selten angefasst wird.

```bash
apt install -y unattended-upgrades apt-listchanges
dpkg-reconfigure -plow unattended-upgrades
```

```bash
nano /etc/apt/apt.conf.d/50unattended-upgrades
```

```
Unattended-Upgrade::Mail "technik@example.de";
Unattended-Upgrade::MailReport "on-change";
Unattended-Upgrade::Remove-Unused-Kernel-Packages "true";
Unattended-Upgrade::Automatic-Reboot "true";
Unattended-Upgrade::Automatic-Reboot-Time "04:00";
```

Prüfen:

```bash
unattended-upgrade --dry-run --debug
```

> Wurde MariaDB nach **Variante B** installiert, deckt `unattended-upgrades`
> die Datenbank nicht zuverlässig ab. Dann zusätzlich einen Kalendereintrag
> anlegen, um vierteljährlich auf MariaDB-Sicherheitsmeldungen zu sehen.

---

## 14. Sicherung

```bash
mkdir -p /var/backups/assetmanagement && chmod 700 /var/backups/assetmanagement
nano /usr/local/sbin/backup-assetmanagement.sh
```

```bash
#!/bin/bash
set -euo pipefail
TS=$(date +%Y%m%d-%H%M)
DEST=/var/backups/assetmanagement

mariadb-dump --single-transaction --quick \
  assetmanagement | gzip > "$DEST/db-$TS.sql.gz"

tar czf "$DEST/uploads-$TS.tar.gz" \
  -C /var/www/assetmanagement storage/app/public

cp /var/www/assetmanagement/.env "$DEST/env-$TS"

find "$DEST" -type f -mtime +30 -delete
```

```bash
chmod 700 /usr/local/sbin/backup-assetmanagement.sh
```

Damit der Dump ohne Passwort im Skript läuft, für `root` eine
`/root/.my.cnf` mit `chmod 600` und den Zugangsdaten anlegen.

Täglich per systemd-Timer oder Cron:

```bash
echo '30 2 * * * root /usr/local/sbin/backup-assetmanagement.sh' \
  > /etc/cron.d/assetmanagement-backup
```

> Die Sicherung enthält mit der `.env` den `APP_KEY` und das Datenbankpasswort.
> Das Verzeichnis gehört ausschließlich `root` (0700) — und beim Auslagern auf
> ein anderes System entsprechend verschlüsselt.

---

## 15. Aufgabenplaner (Cron) – verpflichtend

Der Laravel-Scheduler ist **Pflichtbestandteil** der Installation. Er ruft als
`deploy` minütlich `schedule:run` auf; der interne Zeitplan entscheidet, welche
Wartungsaufgabe tatsächlich fällig ist:

```bash
echo '* * * * * deploy cd /var/www/assetmanagement && php artisan schedule:run >> /dev/null 2>&1' \
  > /etc/cron.d/assetmanagement-scheduler
```

Aktuell hängen daran zwei tägliche Läufe:

| Zeit  | Befehl                          | Zweck |
|-------|---------------------------------|-------|
| 02:30 | `assets:refresh-warranty-until` | Zwischengespeichertes Garantie-/Support-Ende aller Geräte neu berechnen. |
| 02:35 | `virtual-assets:expire`         | Virtuelle Assets, deren EOL-/Ablaufdatum erreicht ist, auf den Status „ausgelaufen“ setzen. |

> **Warum verpflichtend:** Beide Werte pflegt die Anwendung im laufenden Betrieb
> zwar schon ereignisgesteuert bei jedem Speichern. Der reine **Zeitablauf**
> passiert aber ohne Speichervorgang: Ein virtuelles Asset läuft am EOL-Datum
> aus, ohne dass es jemand anfasst – erst dieser tägliche Lauf setzt den Status
> korrekt. Ohne Cron bleiben virtuelle Assets fälschlich „aktiv“ und die
> Garantie-Selbstheilung gegen Direktänderungen an der Datenbank vorbei entfällt.

Einmalig lassen sich die Läufe auch von Hand anstoßen:

```bash
sudo -u deploy php artisan assets:refresh-warranty-until
sudo -u deploy php artisan virtual-assets:expire
```

Ob der Cron tatsächlich feuert, zeigt in der Anwendung die Seite
**Verwaltung → Systemstatus** (nur Administrator): Sie führt den letzten
Herzschlag des Schedulers und den letzten Lauf jeder Wartungsaufgabe. Steht der
Status dort auf „Überfällig“ oder „Noch nie gelaufen“, läuft der Cron nicht.

---

## 16. Anwendung aktualisieren

Vor **jedem** Update eine Sicherung ziehen (Schritt 14, Skript von Hand
aufrufen) und die Anwendung offline nehmen:

```bash
cd /var/www/assetmanagement
/usr/local/sbin/backup-assetmanagement.sh
sudo -u deploy php artisan down
```

### Dateien übertragen

**Variante A – aus dem Repository** (wenn der Server Zugriff darauf hat):

```bash
sudo -u deploy git pull
```

**Variante B – per rsync von der Arbeitsumgebung.** Die Ausschlüsse sind
Pflicht, nicht optional: `--delete` würde sonst die hochgeladenen
Mandantenlogos, die Logs, die `.env`, den `public/storage`-Symlink und das
gesamte `vendor/` löschen (letzteres liegt auf der Arbeitsumgebung meist gar
nicht vor).

```bash
# Von der Arbeitsumgebung aus, im Projektverzeichnis:
rsync -av --delete \
  --exclude '.git/' \
  --exclude 'vendor/' \
  --exclude 'storage/' \
  --exclude 'bootstrap/cache/' \
  --exclude 'public/storage' \
  --exclude '.env' \
  ./ root@assets.example.de:/var/www/assetmanagement/
```

### Nacharbeiten auf dem Server

```bash
cd /var/www/assetmanagement

# 1) Eigentum zuerst, damit deploy überall schreiben kann – rsync legt die Dateien als root an, git mit der
#    Gruppe des deploy-Benutzers. In beiden Fällen verliert www-data sonst
#    den Lesezugriff auf alles Neue und die Seite antwortet mit 500.
chown -R deploy:www-data .

# 2) Alte Caches verwerfen, und zwar VOR composer: Sie können auf Pakete
#    verweisen, die es nicht mehr gibt. Dann bricht jeder Aufruf ab.
rm -f  bootstrap/cache/*.php
rm -rf storage/framework/views/*

# 3) Abhängigkeiten. Erst weitermachen, wenn das ohne Fehler durchläuft.
sudo -u deploy composer install --no-dev --optimize-autoloader

# 4) Eigentum, Rechte und ACL vollständig setzen. Das chown ist hier noch einmal
#    nötig: Neue Pakete gehören der Gruppe deploy, www-data könnte sie nach dem
#    chmod nicht mehr lesen.
chown -R deploy:www-data .
find . -type d -exec chmod 750 {} \;
find . -type f -exec chmod 640 {} \;
chmod 750 artisan
chmod -R u+x vendor/bin 2>/dev/null
setfacl -R  -m u:www-data:rwX -m u:deploy:rwX storage
setfacl -dR -m u:www-data:rwX -m u:deploy:rwX storage

# 5) Datenbank
sudo -u deploy php artisan migrate --force

# 6) Caches neu bauen
sudo -u deploy php artisan config:cache
sudo -u deploy php artisan route:cache
sudo -u deploy php artisan view:cache

# 7) Bytecode-Cache verwerfen – Pflicht wegen opcache.validate_timestamps = 0
systemctl reload php8.4-fpm

sudo -u deploy php artisan up
```

Anschließend die Rechteprüfung aus Schritt 6 laufen lassen. Die ACL auf
`storage/` überlebt `chown` und `chmod`, wird aber gerne übersehen, wenn
jemand zwischendurch von Hand eingreift.

### Wenn sich `composer.json` geändert hat

Auch dann genügt `composer install`: Die passende `composer.lock` kommt mit den Dateien. `composer update` gehört nicht
auf den Produktivserver, es würde ungetestete Versionen einspielen.

> **Ein Framework-Hauptversionssprung gehört nicht ungetestet auf den
> Produktivserver.** Sobald echte Daten in der Anwendung stehen, das Update
> zuerst auf einer Kopie durchspielen: Datenbank-Dump und `storage/app/public`
> auf ein zweites System ziehen, dort Schritt 16 durchlaufen, Etikettendruck
> und Anmeldung prüfen — und erst dann den Produktivserver anfassen.

### Nach dem Update prüfen

```bash
# Test-Abhängigkeiten temporär mitinstallieren
sudo -u deploy composer install
sudo -u deploy php artisan test
sudo -u deploy composer install --no-dev --optimize-autoloader

sudo -u deploy composer audit
```

Im Browser: anmelden, ein Gerät öffnen, ein Etikett drucken und den QR-Code
mit dem Handy scannen. Änderungen an `public/css/app.css` werden ohne
Versionskennung ausgeliefert — dort einmal hart neu laden (Strg+F5), sonst
zeigt der Browser das alte Layout.
---

## 17. Abschluss-Checkliste

- [ ] `APP_DEBUG=false` und `APP_ENV=production` in der `.env`
- [ ] `APP_KEY` gesetzt (`php artisan key:generate` gelaufen)
- [ ] `ADMIN_PASSWORD` war beim Seeding gesetzt — keine Warnung erschienen
- [ ] Administrator-Passwort nach dem ersten Login geändert
- [ ] `https://assets.example.de/.env` liefert 403/404
- [ ] `https://assets.example.de/up` liefert 404
- [ ] `https://assets.example.de/storage/beliebig.php` liefert 404
- [ ] Sicherheits-Header und HSTS erscheinen in `curl -I`
- [ ] `X-Powered-By` fehlt, `Server` nennt keine Version
- [ ] Anmeldung nur über HTTPS erreichbar (HTTP leitet um)
- [ ] Rechteprüfung aus Schritt 6 läuft durch: IST = SOLL in **allen** Zeilen
- [ ] Alle Artisan-Befehle liefen als `deploy`, keiner als `www-data`
- [ ] `.env` hat Modus 640 und gehört nicht `www-data`
- [ ] MariaDB lauscht nur auf `127.0.0.1`
- [ ] `ufw status` zeigt nur SSH und HTTP/HTTPS
- [ ] `unattended-upgrades` läuft und meldet per Mail
- [ ] Sicherung läuft und wurde einmal testweise zurückgespielt
- [ ] `certbot renew --dry-run` ist fehlerfrei durchgelaufen
- [ ] `composer audit` meldet keine bekannten Schwachstellen

---

## Fehlersuche

**500 ohne weitere Angabe** — `storage/logs/laravel.log` ansehen. Fast immer
fehlende Schreibrechte auf `storage/` oder ein fehlender `APP_KEY`. Tritt der
Fehler direkt nach einem `git pull` auf, fehlt `www-data` der Lesezugriff auf
die neuen Dateien — siehe Schritt 16.

**Leerer 500 auf jeder Seite nach einem Update** — Die Anwendung bricht ab, bevor
sie eine Fehlerseite zeigen kann. Meist fehlen Pakete oder ein alter Cache
verweist auf entfernte. Als root:

```bash
cd /var/www/assetmanagement
chown -R deploy:www-data .
rm -f bootstrap/cache/*.php
sudo -u deploy composer install --no-dev --optimize-autoloader
```

Danach die *Nacharbeiten auf dem Server* aus Schritt 16 ab Punkt 4 ausführen.
Den genauen Grund nennt das Log von PHP-FPM oder nginx. `APP_DEBUG` bleibt aus:
Es zeigt Besuchern interne Angaben.

**„Permission denied" bei einem Artisan-Befehl** — Die Rechte aus Schritt 6
stimmen nicht. Den Befehl **nicht** ersatzweise als `www-data` ausführen: Das
macht `bootstrap/cache/` für den Webserver beschreibbar, und dort liegen
PHP-Dateien, die bei jedem Request eingebunden werden.

Wurden bereits Artisan-Befehle als `www-data` ausgeführt, gehören die erzeugten
Caches jetzt dem falschen Benutzer. So wird der Zustand bereinigt — zuerst
löschen und Rechte setzen, dann neu aufbauen:

```bash
cd /var/www/assetmanagement

# 1) Falsch erzeugte Caches entfernen (als root).
#    Das Muster *.php lässt die .gitignore-Platzhalter stehen.
rm -f  bootstrap/cache/*.php
rm -rf storage/framework/views/*

# 2) Eigentum, Rechte und ACL wie in Schritt 6 (als root)
chown -R deploy:www-data .
find . -type d -exec chmod 750 {} \;
find . -type f -exec chmod 640 {} \;
chmod 750 artisan
chmod -R u+x vendor/bin 2>/dev/null

setfacl -R  -m u:www-data:rwX -m u:deploy:rwX storage
setfacl -dR -m u:www-data:rwX -m u:deploy:rwX storage

# 3) Neu aufbauen (als deploy)
sudo -u deploy php artisan package:discover
sudo -u deploy php artisan config:cache
sudo -u deploy php artisan route:cache
sudo -u deploy php artisan view:cache

# 4) Bytecode-Cache verwerfen – Pflicht wegen opcache.validate_timestamps = 0
systemctl reload php8.4-fpm
```

`package:discover` darf dabei nicht fehlen: Schritt 1 löscht mit `packages.php`
und `services.php` auch das Paketverzeichnis. Fehlt es zur Laufzeit, versucht
Laravel es beim ersten Request selbst anzulegen — wozu `www-data` nun bewusst
nicht mehr berechtigt ist. Die Folge wäre ein 500er.

Abschließend die Rechteprüfung aus Schritt 6 laufen lassen.

**Anmeldung schlägt fehl, Formular kommt leer zurück** — Das Session-Cookie ist
standardmäßig auf HTTPS beschränkt. Beim Testen über reines HTTP kommt keine
Sitzung zustande. Entweder HTTPS verwenden oder in der `.env` ausdrücklich
`SESSION_SECURE_COOKIE=false` setzen (nur für lokale Installationen).

**„419 Page Expired" beim Anmelden** — Uhrzeit des Servers prüfen (`timedatectl`)
und ob `storage/framework/sessions` bzw. die Tabelle `sessions` beschreibbar ist.

**Mandantenlogo wird nicht angezeigt** — `php artisan storage:link` vergessen,
oder `www-data` darf in `storage/app/public` nicht schreiben. Prüfen mit
`getfacl storage/app/public`; fehlt der Eintrag `user:www-data:rwx`, die beiden
`setfacl`-Zeilen aus Schritt 6 erneut ausführen.

**Änderungen am Code wirken nicht** — `systemctl reload php8.4-fpm` und
`php artisan config:clear && php artisan route:clear && php artisan view:clear`,
danach die Caches neu aufbauen.
