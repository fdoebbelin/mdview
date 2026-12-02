# Deployment auf All-Inkl (Shared Hosting)

> Status: **Entwurf, noch nicht auf All-Inkl durchgespielt** (ROADMAP M1). Befunde bitte direkt hier eintragen.

## Zielbild

```text
/www/htdocs/w0xxxxxx/              ← $HOME per SSH
├── git/notizen.git                ← deine Bare-Repos (Hook ruft mdview auf)
└── mdview/                        ← Laravel-Projekt (NICHT direkt im Web)
    ├── public/                    ← Zielverzeichnis der Subdomain
    ├── storage/app/mdview/        ← Snapshots
    └── database/database.sqlite
```

## 1. PHP-Version

- Subdomain im KAS: PHP **8.4 oder neuer** (All-Inkl bietet bis 8.5).
- SSH: `php -v`. Die CLI-Version muss ebenfalls ≥ 8.4 sein und sollte zur Web-Version passen. Ist die Standard-CLI älter, den versionsspezifischen Binary suchen (`ls /usr/bin/php*`) und überall verwenden – auch im Hook (`php artisan docs:hook <slug> --install --php=/pfad/zu/php8x`).
- Benötigte Erweiterungen: `mbstring`, `zip`, `pdo_sqlite` (oder `pdo_mysql`), `openssl`, `fileinfo`.

## 2. Code auf den Server bringen

Variante A – mit Git und Composer auf dem Server:

```bash
cd ~ && git clone https://github.com/fdoebbelin/mdview.git
cd mdview && composer install --no-dev --optimize-autoloader
```

Variante B – ohne Composer auf dem Server: Release-Zip von GitHub laden (enthält `vendor/`, siehe `.github/workflows/release.yml`) und nach `~/mdview` entpacken.

## 3. Konfiguration

```bash
cp .env.example .env
php artisan key:generate
```

In `.env` mindestens:

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://docs.deinedomain.de
LOG_STACK=daily
MDVIEW_SYNC_DISPATCH=after_response
MDVIEW_CRON_TOKEN=<lange Zufallszeichenkette>   # nur bei URL-Cron
```

Datenbank: SQLite reicht (`touch database/database.sqlite`). Alternativ MySQL aus dem KAS (`DB_CONNECTION=mysql`, Zugangsdaten eintragen).

```bash
php artisan migrate --force
php artisan config:cache && php artisan route:cache && php artisan view:cache
php artisan docs:user du@example.org --admin
```

## 4. Subdomain

KAS → Subdomain anlegen → Zielverzeichnis **`/mdview/public/`** → SSL (Let's Encrypt) aktivieren. Die mitgelieferte `public/.htaccess` übernimmt das Routing.

## 5. Repositories einbinden

```bash
php artisan docs:add "Notizen" ~/git/notizen.git
php artisan docs:hook notizen --install      # post-receive-Hook schreiben
php artisan docs:sync notizen
```

Ab jetzt aktualisiert jeder `git push` die Ansicht. Die Ausgabe erscheint im Push als `remote: mdview: …`.

## 6. Scheduler (Sicherheitsnetz)

- Wenn Shell-Cronjobs möglich sind: `* * * * * cd ~/mdview && php artisan schedule:run >/dev/null 2>&1`
- Wenn nur URL-Cronjobs möglich sind: alle 15 Minuten `https://docs.deinedomain.de/cron/<MDVIEW_CRON_TOKEN>` aufrufen.

## 7. Updates

```bash
cd ~/mdview && git pull && composer install --no-dev --optimize-autoloader
php artisan migrate --force && php artisan optimize
```

## Offene Punkte für M1

- [ ] Ist `proc_open` in der Web-PHP aktiv? (Sonst funktioniert „Jetzt synchronisieren“ nur für GitHub-Quellen; Hook/CLI sind nicht betroffen.)
- [ ] Welche CLI-PHP-Binaries gibt es?
- [ ] Shell-Cron oder nur URL-Cron?
- [ ] Ist Composer verfügbar, oder wird das Release-Zip gebraucht?
