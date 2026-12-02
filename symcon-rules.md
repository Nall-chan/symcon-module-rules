# Symcon-Arbeitswissen (universell)

Ergänzung zu `symcon-module-rules.md` (Regeln für den Modulcode): Hier steht übergreifendes Arbeits- und Systemwissen für alle Symcon-Libraries (System, SDK-Verhalten, Module Store, Release, Doku-Konventionen). Neues Symcon-Wissen, das nicht nur ein Projekt betrifft, kommt hierher, nicht in die `STATUS.md` oder das Projekt-Gedächtnis.

## Symcon-System und SDK

- `IPSModuleStrict`: Eine per Skript angelegte Instanz (`IPS_CreateInstance`, auch über den MCP-Server) verbindet sich nicht selbst mit einem Parent. Das ist gewolltes Verhalten, kein Fehler: Das Verbinden übernimmt die Konsole (über `GetCompatibleParents` bzw. die `create`-Kette eines Konfigurators). Testinstanzen danach selbst per `IPS_ConnectInstance` verbinden.

- `$_IPS` ist in Symcon ein Superglobal und in jeder Methode ohne `global` verfügbar (z. B. `$_IPS['THREAD']` für die Thread-Nummer im Debug, `$_IPS['SENDER']`).
- Schleifen, die sich selbst per `IPS_RunScriptText` neu starten (z. B. Long Poll), bricht Symcon nach etwa 100 Durchläufen als Endlosschleife ab. Jede Wiederholung stattdessen über `RegisterOnceTimer` entkoppeln; so läuft sie in einem neuen Thread und die Erkennung greift nicht.

- `symcon_tile_preview` friert das HTML der Instanz-Kachel beim Erzeugen des Links ein (`GetVisualizationTile` wird einmal aufgerufen). Nach Änderungen an Kachel-Skript oder CSS einen neuen Link holen. Der Einzel-Link (`…/html/<ID>?…`) lässt sich mit `tile-screenshot.mjs` (TILE_URL) direkt in Kachelgröße aufnehmen; die Seite setzt die Kartenfarbe nicht als Hintergrund, dunkles Design daher nur in der echten Visu prüfen.

- Eigene Aktionen einer Library (Ordner `actions/`, eine JSON-Datei je Aktion): Ohne `includeEnvironments` gelten sie nur für die Umgebung `Default` (Ereignisse, Ablaufpläne, Skript-Editor). Im Dialog „Instanzfunktionen ausführen“ (Kontextmenü im Objektbaum, Umgebung `TestCommands`) erscheinen sie nur mit `"restrictions": {"includeEnvironments": ["Default", "TestCommands"]}`. Diese Angabe gehört **immer** in jede Aktion; per Unit-Test absichern. Prüfen mit `IPS_GetActionsByEnvironment(InstanzID, 'TestCommands', false)`. Neue oder geänderte Aktionen werden erst nach `module_reload` geladen (live geprüft, Symcon 9.1).
## Module Store und Release

- Fragen zum Symcon Module Store (Veröffentlichungsstand, Releases, Kanäle) beantwortet der Agent „Symcon Modul Store Manager“. Ihn fragen, statt den Store-Stand zu vermuten oder aus `STATUS.md` abzuleiten.
- Vor jedem Commit, der in den Store geht, `git status` prüfen: Alle offenen Änderungen (auch `tests/phpunit.xml` und das Submodul `.claude-rules`) gehören in diesen Commit oder werden vorher mit dem Nutzer geklärt. Nichts eigenmächtig ausklammern, sonst passt der eingereichte Commit nicht mehr zum Stand im Repo.

## Dokumentation und Screenshots

- Screenshots von Konfigurationsformularen (`config.png`): ExpansionPanels aufgeklappt aufnehmen, außer das Panel heißt „Experteneinstellungen“.
- Libraries unter der Lizenz „Custom NC-SA“ (Custom Non-Commercial Share-Alike License, Datei `LICENSE`): In READMEs und Formularen steht **kein** gesonderter Hinweis zur kommerziellen Nutzung (z. B. „Bei kommerzieller Nutzung wenden Sie sich bitte an den Autor“ oder „für die nicht kommerzielle Nutzung kostenlos“). Die Lizenz regelt das; bei der Überarbeitung solche Altbestände entfernen, ohne Changelog-Eintrag.
