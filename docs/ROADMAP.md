# Entwicklungsplan

Stand: 2026-11-30 · Legende: ✅ erledigt · 🔜 als Nächstes · ⬜ offen

Leitlinie: **jeder Meilenstein endet in einem lauffähigen, deploybaren Zustand** auf dem Ziel-Hosting (All-Inkl). Erst Kernnutzen (eigene Bare-Repos lesen), dann Quellen, dann Komfort.

```mermaid
flowchart LR
    M0[M0 Gerüst ✅] --> M1[M1 MVP live]
    M1 --> M2[M2 Quellen & Webhooks]
    M1 --> M3[M3 Obsidian-Navigation]
    M3 --> M4[M4 Suche]
    M2 --> M5[M5 Zugriffsrechte]
    M4 --> M6[M6 Release 1.0]
    M5 --> M6
```

---

## M0 – Gerüst ✅

- ✅ Laravel 13.9 Skelett, ohne Vite/Node, `composer.json` angepasst
- ✅ Datenmodell: `repositories`, `sync_runs`, `documents`, `users.is_admin`
- ✅ Quellen: lokal (Bare-Repo), Git-URL (Shallow Clone), GitHub (Zip über API)
- ✅ Sync-Pipeline mit Snapshots, Zip-Filter (Zip-Slip, versteckte Dateien, Größenlimits), Index, Lock, Protokoll
- ✅ Markdown: GFM, Fußnoten, `==Highlights==`, Wikilinks, Embeds, Callouts, TOC, Mermaid, relative Links
- ✅ Web: Übersicht, Ordner/Dokument-Ansicht, Raw-Assets, LIKE-Suche, Login, Admin-CRUD, Webhook, URL-Cron
- ✅ Befehle: `docs:add`, `docs:sync`, `docs:hook`, `docs:user`
- ✅ 51 Tests (Unit + Feature mit echten Git-Repos), Pint-Konfiguration, CI- und Release-Workflow
- ✅ AGENTS.md, HANDOFF.md, Architektur-, Entscheidungs- und Deployment-Doku

## M1 – MVP live auf All-Inkl 🔜

Ziel: die eigenen Bare-Repos auf All-Inkl sind im Browser lesbar und nach jedem Push aktuell.

- 🔜 `composer install` mit vollem Abhängigkeitssatz, `composer.lock` committen, CI auf GitHub grün
- 🔜 GitHub-Repo anlegen (Name/Lizenz siehe HANDOFF „Offene Entscheidungen“), Branch-Schutz für `main`
- ⬜ Deployment nach docs/DEPLOYMENT-ALL-INKL.md durchspielen; Befunde in die Doku zurückschreiben
- ⬜ Klären: Ist `proc_open` in der **Web**-PHP von All-Inkl verfügbar? (betrifft „Jetzt synchronisieren“ bei lokalen/Git-Quellen; Hook und CLI sind nicht betroffen)
- ⬜ Klären: PHP-CLI-Binary auf All-Inkl (`php -v`, ggf. `php83`), in `docs:hook --php=` dokumentieren
- ⬜ Eigene Fehlerseiten (403/404/500) im mdview-Layout
- ⬜ Sichtprüfung der UI auf Desktop und Handy; Kontraste im Dunkelmodus
- ⬜ `/up`-Healthcheck und Log-Rotation (`LOG_STACK=daily`) für Produktion dokumentieren

**Abnahme:** Push auf ein Bare-Repo → nach wenigen Sekunden ist der neue Stand online, Fehler stehen im Sync-Protokoll.

## M2 – Quellen & Webhooks härten

- ⬜ GitHub-Quelle gegen die echte API testen (öffentlich + privates Repo mit Fine-grained-Token)
- ⬜ `RemoteGitSource`: Feature-Test mit lokalem `file://`-Remote; SSH-Deploy-Key-Anleitung
- ⬜ Forgejo/Gitea-Quelle per Archiv-API (ohne git-Binary), z. B. für Codeberg
- ⬜ GitLab-Quelle (Archiv-API) – optional
- ⬜ Webhook-Einrichtung je Anbieter in der Admin-Ansicht erklären (GitHub, Forgejo, `curl` aus Hook)
- ⬜ Sync-Protokoll: Filter nach Status, „letzter Fehler“-Hinweis auf der Startseite für Admins
- ⬜ Mehrere Branches/Tags pro Repository (Versionen der Doku) – Konzept zuerst in DECISIONS.md

## M3 – Obsidian-Navigation

- ⬜ **Backlinks**: beim Indexieren Links extrahieren (`document_links`-Tabelle), unter jedem Dokument „Verlinkt von …“
- ⬜ Seitenleiste mit Ordnerbaum (einklappbar, aktueller Pfad geöffnet)
- ⬜ `aliases` aus dem Frontmatter bei der Wikilink-Auflösung berücksichtigen
- ⬜ Tag-Seiten (`tags` im Frontmatter und `#tag` im Text)
- ⬜ Transklusion `![[Notiz]]` und `![[Notiz#Abschnitt]]` (mit Rekursionsschutz)
- ⬜ Block-Referenzen `[[Notiz#^id]]`
- ⬜ Mermaid lokal ausliefern statt CDN (Datenschutz, offline); optional KaTeX für `$…$`
- ⬜ Syntax-Highlighting für Codeblöcke (serverseitig, z. B. tempest/highlight – Abhängigkeit prüfen)

## M4 – Suche

- ⬜ `SearchIndex`-Interface; Treiber SQLite FTS5 und MySQL FULLTEXT, LIKE als Fallback
- ⬜ Treffer-Hervorhebung, Suche in Überschriften gewichtet
- ⬜ Schnellsuche nach Dokumenttitel (Tastenkürzel `/`)

## M5 – Zugriffsrechte

- ⬜ Rechte pro Repository: Benutzer und Gruppen (Lesen/Verwalten)
- ⬜ Lese-Links mit Token (für Kursteilnehmer ohne Konto), ablaufend
- ⬜ Benutzerverwaltung in der Admin-Oberfläche (heute nur `docs:user`)
- ⬜ Optional: Login über OIDC (z. B. Nextcloud)

## M6 – Release 1.0

- ⬜ Release-Zip mit `vendor/` (Workflow vorhanden) testen: Upload auf Shared Hosting ohne Composer
- ⬜ Installationsanleitung „in 10 Minuten“, Upgrade-Anleitung
- ⬜ mdview dokumentiert sich selbst: `docs/` wird von einer mdview-Instanz angezeigt (Dogfooding)
- ⬜ Englische README-Fassung, Screenshots
- ⬜ CHANGELOG.md, SemVer-Tags, GitHub Releases

---

## Querschnitt (laufend)

- Sicherheit: jede neue Eingabe/Quelle mit Angriffstest (siehe AGENTS.md)
- Barrierefreiheit: Tastaturbedienung, Kontraste, `aria`-Labels
- Performance: Render-Cache greift (Key enthält Commit); bei großen Repos Index-Aufbau messen
- Laravel-Updates: Laravel 14 setzt PHP 8.4 voraus – das ist seit E11 (Mindestversion 8.4) erfüllt; Wechsel nach dessen Release prüfen
