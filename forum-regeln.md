# Thema in der Symcon Community (Forum)

Ergänzung zu `symcon-module-rules.md`. Gilt, sobald für eine Library ein Thema in der Symcon Community angelegt oder aktualisiert wird (Nutzer, 2026-12-12, SIADC09; Vorlage: `https://community.symcon.de/t/modul-omada-controller/145112`).

## Aufbau

- **Kategorie:** Symcon > PHP-Module (Diskussion), `https://community.symcon.de/c/symcon/php-module-diskussion/73`.
- **Titel:** `[Modul] <Name der Library>`, der Name wie im Module Store (`library.json`: `name`).
- **Erster Beitrag:** die Haupt-README, für das Forum angepasst:
  - Erste Zeile nur bei einer reinen Beta, also solange es im Store noch nie eine Stable gab: ``### **Beta-Version im Store unter `<Name>` zu finden!**``. Sobald es eine Stable gab, entfällt der Hinweis, auch bei jeder späteren Beta (Nutzer, 2026-12-14).
  - Hinweisboxen von GitHub (`> [!WARNING]` usw.) rendert das Forum nicht. Sie werden zu farbigem Text mit der Bezeichnung in einer eigenen Zeile, darunter der Text ohne `>`:
    `[color=orange]**Warnung**[/color]` (WARNING), `[color=violet]**Wichtig**[/color]` (IMPORTANT), `[color=blue]**Hinweis**[/color]` (NOTE), `[color=green]**Tipp**[/color]` (TIP), `[color=red]**Achtung**[/color]` (CAUTION).
  - Überschriften fett (`## **1. Funktionsumfang**`), `<!-- omit in toc -->` entfernen, Titel ohne „Symcon-Library: “.
  - Relative Links zeigen auf GitHub: Anker auf `<Repo>/tree/master#anker`, Modul-READMEs auf `<Repo>/blob/master/<Ordner>`, `LICENSE` auf `<Repo>/blob/master/LICENSE`, Modul-READMEs mit Anker auf `<Repo>/blob/master/<Ordner>/README.md#anker`.
  - Bilder der README bleiben enthalten, auch `imgs/install.png` unter „3. Software-Installation“. Das Forum lädt sie direkt von GitHub (`raw.githubusercontent.com`) (Nutzer, 2026-12-31, Plugwise).
  - Unter „2. Changelog“ steht nur „siehe nächster Beitrag.“
- **Zweiter Beitrag:** der Changelog aus der Haupt-README (Überschrift `### **Changelog**`), Links ebenfalls auf GitHub. Bei jedem Release wird dieser Beitrag ergänzt und der erste Beitrag an die README angeglichen.

## Ablauf

- `php .claude-rules/tools/forum-post.php <Ordner der Library> <Zielordner> [beta] [Store-Name]` (`beta` nur bei einer reinen Beta, setzt die Beta-Zeile; den Store-Namen liest das Skript aus dem Installationssatz unter „3. Software-Installation“, die Angabe als Parameter geht vor) erzeugt `forum_post.md` und `forum_changelog.md` aus der Haupt-README (Zielordner außerhalb des Repos, z. B. Scratchpad).
- Im Browser des Nutzers (Chrome, dort ist er im Forum angemeldet) `https://community.symcon.de/new-topic?title=<Titel>&category_id=73` öffnen, den Text über die Zwischenablage einfügen und die Vorschau prüfen (Badges, farbige Texte, Links).
- Vor dem Klick auf „Thema erstellen“ bzw. „Antworten“ den Nutzer fragen: Der Beitrag ist öffentlich. Als Vergleich dient der Rohtext eines vorhandenen Themas (`https://community.symcon.de/raw/<Themen-ID>/1`).
- Nach dem Anlegen den Link des Themas in den Badge „Modul Version“ der Haupt-README eintragen (statt des GitHub-Links) und in `STATUS.md` vermerken.
- Texte für das Forum folgen denselben Regeln wie die README (z. B. keine internen Testversionen nennen, keine Gerätenamen, die der Nutzer ausgeschlossen hat).
