# AGENTS.md – Arbeitsregeln für KI-Agenten (Claude Code, opencode, …)

> Lies zuerst **HANDOFF.md** (aktueller Stand, nächste Schritte). Aktualisiere sie am Ende jeder Sitzung.

## Projekt in einem Satz

**mdview** ist ein Laravel-Dokumentationsbrowser. Er synchronisiert Markdown aus Git-Repositories (lokale Bare-Repos, beliebige Git-URLs, GitHub) und zeigt es im Browser an. Obsidian-Syntax wird verstanden, und das Ganze läuft auf einfachem Shared Hosting (Zielplattform: All-Inkl).

## Stack

- PHP ≥ 8.4 (getestet mit 8.4 und 8.5), Laravel 13, Blade, **kein Node-/Vite-Build** (siehe docs/DECISIONS.md, E2)
- league/commonmark 2.x mit eigener Erweiterung (`app/Markdown/Extension`)
- symfony/yaml für Frontmatter
- SQLite (Standard) oder MySQL/MariaDB
- Tests: PHPUnit 13 (`tests/Unit`, `tests/Feature`), Stil: Laravel Pint (`pint.json`)

## Befehle

```bash
composer setup                 # Erstinstallation (install, .env, key, sqlite, migrate)
composer dev                   # php artisan serve
php artisan test               # alle Tests – müssen vor jedem Commit grün sein
vendor/bin/pint                # Code formatieren   (composer format)
vendor/bin/pint --test         # nur prüfen          (composer lint)

php artisan docs:add "Name" /pfad/zum/repo.git --public --sync
php artisan docs:sync --all [--force]
php artisan docs:hook <slug> --install
php artisan docs:user mail@example.org --admin
```

## Architektur – wo was liegt

| Bereich | Ort | Hinweise |
|---|---|---|
| Quellen | `app/Sources/` | `Source`-Interface: `latestCommit()` und `fetch()` → **Zip** + Commit. Neue Quelle = Enum-Fall in `SourceType` + Klasse + `SourceFactory` |
| Sync-Pipeline | `app/Sync/` | `RepositorySyncer` orchestriert: Zip → `ArchiveExtractor` (filtert) → `SnapshotStore::promote` → `DocumentIndexer` |
| Markdown | `app/Markdown/` | `MarkdownRenderer` ist **Laravel-frei**; alles Umgebungswissen kommt über `Contracts\LinkResolver` |
| Obsidian-Syntax | `app/Markdown/Extension/` | Wikilinks, Embeds, Callouts, Link-Umschreibung, Überschriften-IDs/TOC, Mermaid |
| HTTP | `app/Http/Controllers/` | Browse, Raw, Search, Webhook, Cron, Admin, Login |
| Befehle | `app/Console/Commands/` | `docs:*` |
| Konfiguration | `config/mdview.php` | Dateitypen, Limits, Sync-Modus, Mermaid |
| Doku | `docs/` | ROADMAP, ARCHITECTURE, DECISIONS, DEPLOYMENT-ALL-INKL |

Details: **docs/ARCHITECTURE.md**.

## Unverhandelbare Regeln (Sicherheit)

1. **Jede Pfadverarbeitung läuft über `App\Support\SafePath`**, nie über eigene `str_replace`/`realpath`-Konstrukte.
2. Ausgeliefert wird **nur aus dem aktuellen Snapshot** über `SnapshotStore::resolve()`. Versteckte Pfade (`.git`, `.obsidian`, `.env`) sind nie erreichbar.
3. Nur Dateien aus `mdview.document_extensions` und `mdview.asset_types` gelangen in einen Snapshot. Der `ArchiveExtractor` filtert und legt **niemals Symlinks** an.
4. Markdown wird mit `html_input = escape` und `allow_unsafe_links = false` gerendert. Rohes HTML aus Repos wird nicht ausgeführt, und daran wird nichts gelockert, ohne die Entscheidung in docs/DECISIONS.md festzuhalten.
5. Git wird nur per `Process` mit **Argument-Array** aufgerufen, nie über eine Shell. Branch-Namen werden validiert (kein führendes `-`).
6. Secrets (`webhook_secret`, `access_token`) sind verschlüsselte Casts, tauchen in Logs nur geschwärzt auf (`RunsGit::redact`) und werden nie in Views ausgegeben.
7. Webhooks werden per HMAC oder Token geprüft, mit `hash_equals`.

## Plattform-Grenzen (Shared Hosting)

- Keine Daemons, keine dauerhaft laufenden Queue-Worker voraussetzen. Sync läuft standardmäßig per `dispatch()->afterResponse()` (`MDVIEW_SYNC_DISPATCH`).
- Cron kann auf dem Zielhost eventuell nur URLs aufrufen → `/cron/{token}` muss funktionsfähig bleiben.
- Kein Build-Schritt: CSS/JS liegen fertig in `public/css`, `public/js`.
- Laravels Cache deserialisiert keine Objekte (`cache.serializable_classes = false`). Gecacht werden **Arrays** (siehe `RenderedDocument::toArray()`).

## Konventionen

- **Code, Bezeichner, Kommentare, Commit-Messages: Englisch.** Doku in `docs/`, README, AGENTS/HANDOFF: Deutsch.
- UI-Texte englisch in `__()`; deutsche Übersetzung in `lang/de.json`. **Neue Strings immer dort ergänzen.**
- Commits nach Conventional Commits (`feat:`, `fix:`, `docs:`, `test:`, `refactor:`, `chore:`). Kleine, in sich geschlossene Commits.
- Laravel-13-Stil beibehalten: Model-Attribute (`#[Fillable]`, `#[Hidden]`), `casts()`-Methode, Enums für Zustände.
- Keine neuen Composer-Abhängigkeiten ohne Begründung in docs/DECISIONS.md, denn jede Abhängigkeit wird mit auf das Shared Hosting deployt.

## Tests

- Jede Änderung an Pfad-, Extraktions-, Webhook- oder Rechtelogik braucht einen Test, der den Angriffsfall abdeckt.
- Renderer-Änderungen: `tests/Unit/MarkdownRendererTest.php` mit `Tests\Support\FakeLinkResolver` – ohne Datenbank.
- Sync-Tests arbeiten mit echten Git-Repos (`Tests\Concerns\BuildsGitRepositories`, Fixture `tests/Fixtures/notes`). Wer die Fixture ändert, passt die erwarteten Pfade in den Tests an.
- Jeder Test bekommt ein eigenes Snapshot-Verzeichnis (`Tests\TestCase`).

## Arbeitsablauf für Agenten

1. `HANDOFF.md` lesen, `php artisan test` ausführen, Ausgangslage notieren.
2. Aufgabe aus HANDOFF „Nächste Schritte“ oder aus docs/ROADMAP.md nehmen. Bei Unklarheit fragen statt raten.
3. Umsetzen → Tests → `vendor/bin/pint` → Commit.
4. **HANDOFF.md aktualisieren**: Stand, was verifiziert wurde (und wie), offene Punkte, Sitzungsprotokoll-Zeile.
5. Abgeschlossene Roadmap-Punkte in docs/ROADMAP.md abhaken. Neue Architekturentscheidungen kommen nach docs/DECISIONS.md.

Nicht tun: `.env` committen, Tests abschwächen, damit sie grün werden, Sicherheitsregeln oben umgehen, auf `main` force-pushen.
