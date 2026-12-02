# Architektur

## Überblick

```mermaid
flowchart LR
    subgraph Quellen
        L[(Lokales Bare-Repo)]
        G[(Git-URL)]
        H[(GitHub API)]
    end
    T1[post-receive-Hook<br>docs:sync --trigger=hook] --> S
    T2[Webhook POST /webhooks/slug] --> J[SyncRepositoryJob<br>afterResponse]
    T3[Scheduler / URL-Cron] --> S
    T4[Admin: Jetzt synchronisieren] --> J
    J --> S[RepositorySyncer]
    L & G & H -->|Zip + Commit| S
    S --> X[ArchiveExtractor<br>filtern]
    X --> P[SnapshotStore<br>storage/app/mdview/id/commit]
    P --> I[DocumentIndexer<br>Tabelle documents]
    P --> B[BrowseController]
    I --> B
    B --> R[MarkdownRenderer<br>+ MdviewExtension]
    R --> C[(Cache: Array)]
```

## Sync-Pipeline (`app/Sync/RepositorySyncer.php`)

1. `SyncRun` anlegen (Protokoll), Cache-Lock pro Repository holen. Läuft schon ein Sync, wird `skipped` protokolliert.
2. `Source::latestCommit()` – gleicher Commit wie `current_commit` und Snapshot vorhanden → `unchanged`, fertig.
3. `Source::fetch()` legt ein **Zip** des Commits in ein Arbeitsverzeichnis.
   - lokal: `git --git-dir=… archive --format=zip`
   - Git-URL: `git clone --depth=1 --single-branch` → `git archive`
   - GitHub: `GET /repos/{o}/{r}/zipball/{sha}` (kein git, kein `proc_open` nötig)
4. `ArchiveExtractor` kopiert Eintrag für Eintrag in ein Staging-Verzeichnis: nur Dokumente/Assets, keine versteckten Pfade, keine Symlinks, Größenlimits, optional nur `docs_path` (wird zur Wurzel).
5. `SnapshotStore::promote()` benennt Staging → `<id>/<commit>` um (atomar).
6. In **einer** DB-Transaktion: `DocumentIndexer` baut `documents` neu auf, `current_commit` wird umgeschaltet. Leser sehen also entweder den alten oder den neuen Stand, nie einen halben.
7. Alte Snapshots löschen (`mdview.keep_snapshots`), Arbeitsverzeichnisse aufräumen, Lock freigeben.

## Rendering (`app/Markdown/`)

- `MarkdownRenderer` – reine Klasse ohne Laravel: CommonMark + GFM + Fußnoten + Highlight + `MdviewExtension`.
- `Contracts\LinkResolver` – einzige Schnittstelle zur Umgebung (existiert Pfad X? Wo liegt „Notiz“? Welche URL?).
  - Produktion: `RepositoryLinkResolver` (Snapshot + `documents`-Tabelle + `route()`)
  - Tests: `Tests\Support\FakeLinkResolver`
- `MdviewExtension` registriert:
  - `WikilinkParser` (Inline, vor den Klammer-Parsern): `[[…]]`, `![[…]]`
  - `CalloutProcessor`: `> [!typ]±` → `Callout`-Knoten (`<div>` bzw. `<details>`)
  - `HeadingAnchorProcessor`: IDs mit dem Slug-Normalizer von CommonMark + TOC
  - `LinkRewriter`: relative Links/Bilder → `route('browse'|'raw')`
  - `FencedCodeRenderer`: ```` ```mermaid ```` → `<pre class="mermaid">`
- `DocumentService` cacht das Ergebnis als Array. Der Schlüssel enthält Repo-ID, Commit und Pfad, sodass ein neuer Sync den Cache automatisch „invalidiert“.

### Wikilink-Auflösung (wie Obsidian)

1. exakter Pfad relativ zum aktuellen Ordner, 2. exakter Pfad ab Wurzel, 3. Dateiname irgendwo im Repo (Tabelle `documents`, Spalte `name`). Bei mehreren Treffern gewinnt erst derselbe Ordner, dann der kürzeste Pfad, dann das Alphabet. Ohne Endung wird `.md` angenommen.

## Datenmodell

| Tabelle | Zweck |
|---|---|
| `repositories` | Quelle (Typ, Ort, Branch, Unterordner), Sichtbarkeit, verschlüsselte Secrets, Sync-Zustand |
| `sync_runs` | Protokoll je Sync-Versuch (Auslöser, Status, Commit, Anzahl, Meldung, Dauer) – Pruning nach 30 Tagen |
| `documents` | Index des aktuellen Snapshots: Dokumente und Assets, Titel, Body (Suche), Frontmatter |
| `users` | Login; `is_admin` für Verwaltung |

## HTTP-Routen

| Route | Controller | Schutz |
|---|---|---|
| `GET /` | `RepositoryController@index` | sichtbare Repos |
| `GET /r/{repo}/{path?}` | `BrowseController@show` | Policy `view` |
| `GET /raw/{repo}/{path}` | `RawController` | Policy `view`, Typ-Whitelist, CSP `sandbox`, `nosniff` |
| `GET /search` | `SearchController` | nur sichtbare Repos |
| `/admin/repositories…` | `Admin\RepositoryController` | `auth` + `can:manage` |
| `POST /webhooks/{repo}` | `WebhookController` | HMAC/Token, CSRF-frei, Throttle |
| `GET /cron/{token}` | `CronController` | Token aus `.env`, sonst 404 |

## Sicherheitsmodell (Kurzfassung)

- Pfade: `SafePath::normalize()` (kein Entkommen aus der Wurzel) + `SafePath::resolve()` (`realpath`-Prüfung gegen Symlinks, versteckte Segmente verboten).
- Inhalte: nur Whitelist-Dateitypen im Snapshot; Markdown-HTML wird escaped; unsichere Link-Schemata werden entfernt; SVG wird nur mit `sandbox`-CSP ausgeliefert.
- Prozesse: git nur mit Argument-Array, validierte Branch-Namen, `GIT_TERMINAL_PROMPT=0`, Tokens in Fehlermeldungen geschwärzt.
- Zugriff: zweistufig (öffentlich/privat), Verwaltung nur für Admins, kein Self-Signup, Login gedrosselt.
