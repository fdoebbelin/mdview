# HANDOFF – Übergabe zwischen Sitzungen

> Für Menschen und Agenten. **Zu Beginn lesen, am Ende aktualisieren.** Regeln: AGENTS.md · Plan: docs/ROADMAP.md

## Aktueller Stand

**Meilenstein:** M0 (Gerüst) abgeschlossen → als Nächstes **M1 – MVP live auf All-Inkl**
**Stand vom:** 2026-12-02 · **Branch:** `main`, GitHub: `fdoebbelin/mdview`

Was existiert und funktioniert:

- Laravel-13-Anwendung ohne Node-Build, deutsche Oberfläche über `lang/de.json`
- Quellen: lokales Bare-Repo, Git-URL, GitHub-API
- Sync-Pipeline mit Snapshots, Filter, Index, Protokoll, Lock; Hook-Installer `docs:hook`
- Markdown-Rendering mit Obsidian-Syntax (Wikilinks, Embeds, Callouts, TOC, Mermaid, Frontmatter)
- Ordner-/Dokumentansicht, Assets, Suche (LIKE), Login, Admin-CRUD mit Sync-Protokoll, Webhook (GitHub/Gitea/Forgejo/Token), URL-Cron

## Wie verifiziert wurde (2026-11-30)

| Prüfung | Ergebnis |
|---|---|
| `vendor/bin/phpunit` gegen **Laravel 13.44.1 / PHP 8.3.6 / PHPUnit 12.5** | ✅ 51 Tests, 176 Assertions |
| Laravel Pint (`pint.json`, Preset laravel) | ✅ bestanden |
| End-to-End: Bare-Repo → `docs:hook --install` → `git push` → Hook synchronisiert → Seiten per `artisan serve` abgerufen | ✅ Status 200 für Übersicht/Ordner/Dokument/Suche/PNG, 404 für `../../.env`, 302 → Login für `/admin` |
| ArchiveExtractor mit manipuliertem Zip (Zip-Slip, `.git`, `.php`, Übergröße) | ✅ nichts außerhalb des Ziels, nur erlaubte Typen |

**Einschränkungen dieser Prüfung** – bitte im ersten Schritt nachholen:

- ~~Abhängigkeiten ohne Packagist, keine `composer.lock`~~ → erledigt am 2026-12-02 (siehe Sitzungsprotokoll).
- `GitHubArchiveSource` und `RemoteGitSource` sind **nicht gegen echte Server getestet**: kein Netz im Testlauf, kein Feature-Test für RemoteGit.
- ~~UI nur als HTML geprüft~~ → am 2026-12-02 per Playwright angesehen (Desktop 1280 px / Handy 390 px, hell/dunkel). Mermaid konnte dabei nicht geprüft werden (CDN in der Sandbox gesperrt).
- Auf All-Inkl selbst lief noch nichts.

## Nächste Schritte (in dieser Reihenfolge)

1. ~~`composer install` (vollständig) → `php artisan test` → `composer.lock` committen.~~ ✅ 2026-12-02
2. GitHub-Repo anlegen, pushen, CI-Workflow `ci.yml` beobachten (seit 2026-12-02: PHP 8.4 und 8.5).
3. ~~UI im Browser ansehen, Auffälligkeiten als Issues anlegen.~~ ✅ 2026-12-02 – zwei Fehler behoben, Issues #6–#9 ebenfalls behoben. Mermaid noch selbst im Browser prüfen.
4. Deployment nach `docs/DEPLOYMENT-ALL-INKL.md` auf All-Inkl durchspielen, die offenen Punkte dort beantworten.
5. Feature-Test für `RemoteGitSource` mit `file://`-Remote ergänzen (ROADMAP M2).
6. Eigene Fehlerseiten (ROADMAP M1).

## Offene Entscheidungen

| Frage | Vorschlag | Entscheidung |
|---|---|---|
| Projektname | `mdview` (Arbeitstitel) | ☐ |
| Lizenz | MIT (wie Laravel-Skelett) – Rechteinhaber in `LICENSE` prüfen | ☐ |
| Repo öffentlich ab Tag 1? | ja, Secrets liegen nur in `.env` | ☐ |
| Mermaid über CDN oder lokal | vorerst CDN, in M3 lokal | ☐ |
| Datenbank auf All-Inkl | SQLite (eine Datei, Backup = Kopie) | ☐ |

## Bekannte Risiken / Stolpersteine

- **`proc_open` in Web-PHP:** Falls All-Inkl es sperrt, läuft „Jetzt synchronisieren“ für lokale und Git-Quellen ins Leere. Hook und CLI sind nicht betroffen. Abhilfe: Sync nur per Hook, Cron oder GitHub-Quelle.
- **Absolute URLs im Render-Cache:** Links werden mit `route()` absolut erzeugt. Wer `APP_URL` oder den Host ändert, muss `php artisan cache:clear` ausführen. Installation in einem Unterordner statt auf einer Subdomain ist ungetestet.
- **Große Repos:** Der Index wird bei jedem Sync komplett neu aufgebaut. Für Notiz-Repos mit < 5.000 Dateien unkritisch; messen, bevor optimiert wird.
- **Normales Arbeitsverzeichnis als Quelle** (z. B. Projekt mit `docs/`-Ordner): Quelle ist die Repo-Wurzel, dazu `--path=docs`. Angezeigt wird nur der committete Stand des Branches. `post-receive` feuert dort nie, deshalb nach Commits `docs:sync <slug>`; `docs:add` und die Admin-Seite erkennen das (`LocalGitSource::isWorkingTree`) und nennen den Sync-Befehl statt des Hooks. Liegt `.git` als Datei vor (Worktree/Submodul), wird das Repo nicht erkannt.
- **Test-Cache serialisiert nicht** (`array`-Store, `serialize => false`), Produktion (database/file) schon. Fehler durch nicht-cachebare Objekte fallen in Tests nur auf, wenn der Test `cache.stores.array.serialize` einschaltet (siehe `BrowseTest::test_cached_document_with_date_property_renders_again`).
- **Layout-Variablen:** Das Layout liest `$searchRepository`, nicht `$repository`. Grund: Blade reicht alle Variablen der Kind-View ans Layout weiter, auch `@foreach`-Schleifenvariablen. Nie generische Namen im Layout auswerten.
- In der Sandbox schlug die Push-Negotiation fehl (`expected 'acknowledgments'`). Das war ein Effekt der Testumgebung, der Push selbst lief.

## Sitzungsprotokoll

| Datum | Wer | Was |
|---|---|---|
| 2026-11-30 | Claude (claude.ai) | Gerüst M0 erstellt, Tests/Pint/E2E wie oben verifiziert, Doku (AGENTS, ROADMAP, ARCHITECTURE, DECISIONS, DEPLOYMENT) angelegt |
| 2026-12-02 | Claude Code (Cloud) | Vollständiges `composer install` über Packagist, `composer.lock` committet; `php artisan test` ✅ 51/176, Pint ✅. Szenario „Repo mit `docs/`-Unterordner“ simuliert (`docs:add … --path=docs --sync`): Ordner/Dokument 200, nicht committete Datei 404, `../src/a.php` 404 |
| 2026-12-02 | Claude Code (Cloud) | Fix: Frontmatter-Datumswerte (`date: 2026-11-30`) wurden als `DateTime` gecacht und kamen als `__PHP_Incomplete_Class` zurück → 500 ab dem zweiten Aufruf. `FrontMatter` wandelt Daten jetzt in Strings um, Render-Cache-Schlüssel auf `v2` gehoben (alte Einträge werden ignoriert). Regressionstests rot ohne Fix / grün mit Fix; 53 Tests, 185 Assertions ✅, Pint ✅ |
| 2026-12-02 | Claude Code (Cloud) | README-Schnellstart mit zwei konkreten Beispielen: `docs/`-Ordner eines Projekts (`--path=docs`, nur committeter Stand, `docs:sync` nach Commits) und Bare-Repo mit Hook. Vom Nutzer mit seinem Projekt bestätigt. Danach: Dependabot hatte PHPUnit auf `^13.4.8` gehoben (verlangt PHP ≥ 8.4.1) ohne Lock-Update → zurück auf `^12.5.12`, `config.platform.php = 8.3.0`, Dependabot-Ignore, DECISIONS E11 |
| 2026-12-02 | Claude Code (Cloud) | Mindestversion auf PHP 8.4 angehoben (All-Inkl bietet bis 8.5): `require.php ^8.4`, `config.platform.php 8.4.1`, PHPUnit 13, CI-Matrix 8.4/8.5, `release.yml` 8.4, Dependabot-Ignore entfernt, DECISIONS E11 neu gefasst. In der Cloud-Sandbox nicht testbar (nur PHP 8.3); CI ✅ 8.4 und 8.5 (PHPUnit 13.4.8, 53/185), Nutzer lokal ✅ PHP 8.5: 53 Tests, 185 Assertions |
| 2026-12-02 | Claude Code (Cloud) | UI-Screenshots (Playwright, Demo-Repo). Fixes: Kopfsuche auf Start-/Adminseiten war auf das letzte Repo der Liste beschränkt (`@foreach`-Variable `$repository` leckte ins Layout) → `$searchRepository`; JS-Fehler `target?.closest is not a function` ohne `#anker` und `URIError` bei kaputtem Anker. Tests rot ohne / grün mit Fix, 55 Tests, 197 Assertions ✅ (lokal PHP 8.3), JS per Playwright geprüft. Issues #6–#9 angelegt |
| 2026-12-02 | Claude Code (Cloud) | Issues #6–#9 behoben: Theme-Schalter als SVG-Button 32 px mit `aria-label` (#6); Admin-Seite und `docs:add` unterscheiden Bare-Repo/Arbeitsverzeichnis, `pre` überall gerahmt (#7); `RenderedDocument::outline()` lässt die Titel-H1 im Inhaltsverzeichnis weg (#8); `font-variant-ligatures: none` für Code (#9). 58 Tests, 215 Assertions ✅ (lokal PHP 8.3), neue Tests rot ohne Fix; Optik per Playwright-Screenshots geprüft |
