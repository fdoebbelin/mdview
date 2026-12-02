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
- Kein Node-Build, keine Queue-Worker, SQLite reicht: läuft auf Hosting mit PHP 8.3 und SSH

## Schnellstart (lokal)

```bash
git clone https://github.com/fdoebbelin/mdview.git && cd mdview
composer setup
php artisan docs:user du@example.org --admin
php artisan docs:add "Meine Notizen" ~/pfad/zu/notizen --public --sync
composer dev      # → http://localhost:8000
```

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
