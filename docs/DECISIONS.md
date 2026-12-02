# Architekturentscheidungen

Kurzform von ADRs. Neue Entscheidungen unten anhängen. Status: angenommen · ersetzt durch En · verworfen.

## E1 – Laravel 13, PHP ≥ 8.3 (angenommen, 2026-11-30; Mindestversion durch E11 auf 8.4 angehoben)
Laravel 13 ist aktuell und läuft mit PHP 8.3. Laravel 14 wird PHP 8.4 voraussetzen; der Wechsel erfolgt erst, wenn das Ziel-Hosting 8.4 für Web und CLI bietet.

## E2 – Kein Node-/Vite-Build (angenommen)
Deployment auf Shared Hosting soll ohne Node-Toolchain gehen. Blade + eine handgeschriebene CSS-Datei + wenig JS. Konsequenz: kein Tailwind, keine SPA. Wenn später ein Build nötig wird, entstehen die Assets in CI und werden ins Release-Zip gelegt, nie auf dem Server.

## E3 – Snapshots im Dateisystem statt Git zur Laufzeit lesen (angenommen)
Webanfragen lesen nur fertige Dateien. Kein `git` oder `proc_open` pro Seitenaufruf, gleiche Lesewege für alle Quellen, atomarer Wechsel über Verzeichnisname + `current_commit`. Kosten: Speicherplatz (begrenzt durch `keep_snapshots`).

## E4 – Zip als gemeinsames Austauschformat aller Quellen (angenommen)
`git archive --format=zip` und GitHub-Zipballs liefern dasselbe Format. Damit ist die Filter- und Sicherheitslogik nur einmal implementiert (`ArchiveExtractor`). `ext-zip` wird vorausgesetzt.

## E5 – Markdown-Schicht ohne Laravel (angenommen)
`MarkdownRenderer` und `MdviewExtension` kennen nur `LinkResolver`. Das macht sie schnell testbar und später ggf. als eigenes Paket herauslösbar (z. B. für ein Obsidian-Publishing-Werkzeug).

## E6 – Sync „after response“ statt Queue-Worker (angenommen)
Shared Hosting hat keine dauerhaften Worker. Webhook und Admin-Button antworten sofort und synchronisieren danach im selben PHP-Prozess. Per `MDVIEW_SYNC_DISPATCH=queue` umschaltbar, wenn ein Worker verfügbar ist.

## E7 – Rohes HTML in Markdown wird escaped (angenommen)
Sicherheit vor Darstellungstreue: Repos können fremde Inhalte enthalten. Obsidian-Features, die sonst HTML bräuchten (Callouts, Embeds), sind als eigene Knoten umgesetzt. Eine spätere Option „HTML erlauben (nur vertrauenswürdige Repos)“ bräuchte einen HTML-Sanitizer.

## E8 – Zweistufige Sichtbarkeit (angenommen, vorläufig)
Öffentlich / privat (alle angemeldeten Nutzer). Feingranulare Rechte folgen in M5.

## E9 – Render-Cache als Array (angenommen)
Laravel 13 setzt `cache.serializable_classes = false`; Objekte kämen als `__PHP_Incomplete_Class` zurück. `RenderedDocument::toArray()/fromArray()`. Auch der Inhalt muss objektfrei sein: `FrontMatter` wandelt YAML-Datumswerte in Strings um.

## E10 – Englischer Code, deutsche Doku und Übersetzung (angenommen)
Code und UI-Schlüssel englisch (öffentliches GitHub-Projekt), Standardsprache der Oberfläche Deutsch über `lang/de.json`; Projektdoku deutsch.

## E11 – Mindestversion PHP 8.4, Abhängigkeiten für 8.4 aufgelöst (angenommen, 2026-12-02)
All-Inkl bietet PHP bis 8.5, daher ist die Mindestversion 8.4 (`require.php = ^8.4`); CI testet 8.4 und 8.5. `composer.json` setzt `config.platform.php = 8.4.1`, damit `composer update` auch auf Rechnern mit neuerem PHP nur 8.4-taugliche Versionen in `composer.lock` schreibt (8.4.1, weil PHPUnit 13 das verlangt). Wer die Mindestversion ändert, passt `require.php`, die Plattform, die CI-Matrix, `release.yml` und diese Entscheidung gemeinsam an.
