# mdview

**Dokumentationsbrowser für Markdown in Git-Repositories – Obsidian-tauglich, gebaut für einfaches Shared Hosting.**

*A Laravel app that syncs Markdown from Git repositories and renders it as a browsable, searchable documentation site – Obsidian syntax included, no build step, runs on plain shared hosting.*

> Status: frühes Gerüst (Meilenstein M0). Plan siehe [docs/ROADMAP.md](docs/ROADMAP.md).

## Funktionen

- **Quellen:** lokale Bare-Repos (ideal mit `post-receive`-Hook), beliebige Git-URLs, GitHub (Download über die API, kein `git` nötig)
- **Immer aktuell:** Hook, Webhook (GitHub, Gitea/Forgejo, Token), Scheduler oder per Knopfdruck
- **Obsidian-Syntax:** `[[Wikilinks]]`, `[[Notiz#Abschnitt|Alias]]`, `![[bild.png|300]]`, Callouts `> [!tip]-`, Frontmatter-Eigenschaften, `==Markierungen==`, Mermaid
- **GitHub Flavored Markdown:** Tabellen, Aufgabenlisten, Fußnoten, Autolinks
- Ordneransicht mit README, Inhaltsverzeichnis, Suche, Dunkelmodus
- Öffentliche und private Repositories, Login, Verwaltungsoberfläche mit Sync-Protokoll
- Kein Node-Build, keine Queue-Worker, SQLite reicht: läuft auf Hosting mit PHP 8.4 (oder 8.5) und SSH

## Schnellstart (lokal)

```bash
git clone https://github.com/fdoebbelin/mdview.git && cd mdview
composer setup                                   # install, .env, Schlüssel, SQLite, Migrationen
php artisan docs:user du@example.org --admin     # fragt nach dem Passwort
```

Danach eine Quelle eintragen (eines der beiden Beispiele) und starten:

```bash
composer dev      # → http://localhost:8000
```

### Beispiel 1: `docs/`-Ordner eines Projekts

Das Projekt liegt als normales Git-Arbeitsverzeichnis unter `~/Projekte/MeinProjekt`, die Doku im Unterordner `docs/`:

```bash
git -C ~/Projekte/MeinProjekt branch --show-current      # Branch prüfen, Standard ist main
php artisan docs:add "MeinProjekt" ~/Projekte/MeinProjekt --path=docs --public --sync
```

→ http://localhost:8000/r/meinprojekt (der Slug wird aus dem Namen gebildet, sonst `--slug=`)

- **Quelle ist die Repo-Wurzel**, nicht der `docs/`-Ordner. `--path=docs` beschränkt die Anzeige auf den Unterordner, der übrige Projektcode ist nicht erreichbar.
- Heißt der Branch nicht `main`, `--branch=master` o. Ä. ergänzen.
- **Angezeigt wird nur der committete Stand** des Branches, nicht der Arbeitsstand. Nach einem Commit aktualisieren:
  ```bash
  php artisan docs:sync meinprojekt
  ```
- Einen `post-receive`-Hook gibt es hier nicht (der greift nur bei Bare-Repos, in die gepusht wird). `docs:add` und die Verwaltungsseite erkennen das Arbeitsverzeichnis und nennen stattdessen den Sync-Befehl.

### Beispiel 2: Notiz-Repo als Bare-Repo mit Hook

Für ein Obsidian-Vault, das per `git push` auf denselben Rechner/Server geht:

```bash
php artisan docs:add "Notizen" ~/git/notizen.git --public --sync
php artisan docs:hook notizen --install          # jeder Push synchronisiert automatisch
```

Ohne `--public` ist ein Repository nur nach Login sichtbar.

## Befehle

| Befehl | Zweck |
|---|---|
| `docs:add <name> <quelle>` | Repository registrieren (Typ wird erkannt; `--branch`, `--path`, `--public`, `--sync`) |
| `docs:sync <slug…>` / `--all` / `--stale` | Synchronisieren (`--force` entpackt neu) |
| `docs:hook <slug> --install` | `post-receive`-Hook in ein lokales Bare-Repo schreiben |
| `docs:user <mail> --admin` | Benutzer anlegen/ändern |

## Dokumentation

- [Deployment auf All-Inkl](docs/DEPLOYMENT-ALL-INKL.md)
- [Architektur](docs/ARCHITECTURE.md) · [Entscheidungen](docs/DECISIONS.md) · [Roadmap](docs/ROADMAP.md)
- Für Mitwirkende und KI-Agenten: [AGENTS.md](AGENTS.md), [HANDOFF.md](HANDOFF.md)

## Entwicklung

```bash
php artisan test        # Tests (brauchen das git-Binary)
composer lint           # Pint prüfen
composer format         # Pint anwenden
```

## Lizenz

MIT – siehe [LICENSE](LICENSE).
