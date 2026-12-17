# Doku-, README- und Changelog-Regeln (Symcon-Libraries)

Ergänzung zu `symcon-module-rules.md`. Gilt, sobald PHPDoc, `form.json`-Doku, READMEs, Screenshots oder der Changelog angefasst werden.

- **Dokumentation:**
  - Nutze PHPDoc für Klassen, Methoden und Variablen.
  - Beschreibe die Funktionalität und Parameter der Methoden.
  - Dokumentiere die Modulkonfiguration im form.json.
  - Feste Breiten (`width`) im form.json an der längsten Übersetzung ausrichten. Deutsche Texte sind meist länger als die englischen Originale.
  - Erstelle im Hauptordner eine README.md mit einer Anwenderbeschreibung der Library und dessen Bestandteile.
  - Der Aufbau der README.md sollte wie folgt aussehen:
    - **1. Funktionsumfang**
    - **Vorbemerkungen** <Bei Bedarf einfügen, wenn z. B. umfangreiche Vorbereitungen an Hardware oder Software notwendig sind, um die Library nutzen zu können. Details siehe die nächsten zwei Punkte.>
      - **Zur Library** <Kurze Leistungsabgrenzung wenn z.B. nicht der ganze Protokollstack, oder nicht alle Geräte unterstützt werden.>
      - **Zur Integration von Geräten** <Beschreibung wenn z.B. vorher bestimmte Freigaben, API-Keys, Zugangsdaten usw. benötigt werden, damit die Library genutzt werden kann.>
    - **2. Voraussetzungen**
    - **3. Software-Installation** <Nur über den Module Store. Nie das Module Control bzw. eine Git-URL als Alternative nennen, auch nicht vor der Veröffentlichung im Store.>
    - **4. Enthaltene Module**
      - <Auflistung alle Module mit Überschrift (+Link zur Dokumentation) und kurzer Beschreibung der Funktionalität>
    - **5. Anhang**
      - **1. GUID der Module**
      - **2. Changelog**
      - **3. Spenden** <Einleitungssatz nur „Schenkungen als Unterstützung für den Autor werden hier akzeptiert:“, ohne „für die nicht kommerzielle Nutzung kostenlos“; die Nutzungsbedingungen regelt die Lizenz. Gleicher Text (englisch „Donations in support of the author are accepted here:“) im Spendenbereich der `form.json`.>
    - **6. Lizenz**
    - **7. Rechtliche Hinweise** (optional) <Für Libraries, die Geräte oder Dienste eines Herstellers anbinden: keine Verbindung zum Hersteller (genaue Firmierung laut Impressum recherchieren, auch Vorgänger- oder Muttergesellschaft, wenn deren Marke im Namen steht), Quelle der Protokollkenntnisse (z. B. frei verfügbare Herstellerdokumentation), Markenhinweis (Marken der jeweiligen Inhaber, nur zur Bezeichnung kompatibler Geräte verwendet). Nur in der Haupt-README. Beispiel: BVIP.>
  - **Library mit genau einem Modul:** nur eine zusammenhängende README.md im Hauptordner, keine zweite im Modulordner (Nutzer, 2026-12-05, GitHubStatus). Aufbau wie die Modul-README unten (1. Funktionsumfang bis 10. Lizenz), **3. Software-Installation** mit dem Text und `install.png` der Haupt-README, im Anhang zusätzlich **GUID der Module** vor dem Changelog; „4. Enthaltene Module“ entfällt. Alle Bilder liegen dann in `imgs/` im Hauptordner.
  - Erstelle in jedem Ordner eine README.md mit einer Anwenderbeschreibung des Moduls und dessen Funktionalität.
  - Der Aufbau der README.md sollte wie folgt aussehen:
    - **1. Funktionsumfang**
    - **2. Voraussetzungen**
    - **3. Software-Installation** <Nur ein Verweis auf die Haupt-README, in allen Modulen gleich formuliert: „Dieses Modul ist Bestandteil der [<Library> Library](../README.md#3-software-installation).“>
    - **4. Einrichten der Instanzen in IP-Symcon**
    - **5. Statusvariablen** <Tabelle der Statusvariablen, danach immer eine zweite Tabelle „Folgende Profile werden genutzt:“ mit den Spalten `Ident` und `Profil`, sofern Variablen noch Profile (auch Systemprofile wie `~Song`) statt Darstellungen nutzen, sonst entfällt sie. Profile nicht zusätzlich in der Spalte Beschreibung nennen. Per Unit-Test gegen den Modulcode prüfen (Beispiel: Kodi, `PresentationTest::testReadmesListUsedProfiles`).>
    - **6. Visualisierung**
      - **Kachel Visualisierung**
      - **WebFront Visualisierung**
    - **7. PHP-Befehlsreferenz**
    - **8. Aktionen**
    - **9. Anhang**
      - **1. Changelog**
      - **2. Spenden** <Einleitungssatz wie in der Haupt-README.>
    - **10. Lizenz**
  - Im Abschnitt **8. Aktionen** der Modul-READMEs: Wird immer einleitend folgender Standardtext verwendet:
    `**Grundsätzlich können alle bedienbaren Statusvariablen als Ziel einer [`Aktion`](https://www.symcon.de/service/dokumentation/konzepte/automationen/ablaufplaene/aktionen/) mit `Auf Wert schalten` angesteuert werden, so dass hier keine speziellen Aktionen benutzt werden müssen.**`
- **README-Format:**
  - Zielplattform ist GitHub ([GitHub Flavored Markdown](https://docs.github.com/de/get-started/writing-on-github/getting-started-with-writing-and-formatting-on-github/basic-writing-and-formatting-syntax)). Der Symcon Module Store zeigt die README nicht an (dort gibt es nur ein eigenes Textfeld beim Einreichen).
  - Die von GitHub **gerenderte** Seite wird vom Autor per Kopieren aus dem Browser in das Symcon Community Forum übernommen. Daher:
    - Keine eingeklappten Bereiche (`<details>`): eingeklappter Inhalt wird beim Kopieren nicht mit übernommen.
    - Kein Inhalt, der nur durch GitHub-spezifisches HTML/JavaScript funktioniert. Bilder und Links werden vom Browser als absolute Adressen kopiert und sind damit unkritisch.
  - Das Inhaltsverzeichnis (`<!-- omit in toc -->`) pflegt ein VS-Code-Plugin, aber nur wenn der Autor die Datei bearbeitet. Werden Überschriften hinzugefügt, umbenannt oder entfernt, das Inhaltsverzeichnis selbst passend anpassen.
  - Hinweisboxen ([Alerts](https://docs.github.com/de/get-started/writing-on-github/getting-started-with-writing-and-formatting-on-github/basic-writing-and-formatting-syntax), Abschnitt „Alerts“) sparsam und nur für wirklich wichtige Aussagen einsetzen, nie innerhalb von Listen oder Tabellen, mit Leerzeile davor und danach:
    - `> [!NOTE]` Einschränkungen und Hintergrundinfos (z.B. Funktion aktuell nicht verfügbar).
    - `> [!TIP]` Empfohlene Vorgehensweise (z.B. Instanzen über die Discovery anlegen).
    - `> [!IMPORTANT]` Pflichtvoraussetzungen und häufige Fehlbedienungen (z.B. erwartetes Werteformat, Erreichbarkeit ohne Anmeldung, kommerzielle Nutzung).
    - `> [!WARNING]` Gefahr von Fehlfunktionen oder Datenverlust (z.B. Löschen von Statusvariablen, Testphase der Library).
    - `> [!CAUTION]` Nicht rückgängig zu machende Aktionen.
    - Der Standardtext in **8. Aktionen** bleibt fetter Fließtext und wird nicht in eine Hinweisbox gesetzt.
  - PHP-Code (Funktionssignaturen und Beispiele) immer als Codeblock mit Sprachangabe ` ```php `, nie als Inline-Code. Signaturen im Format `bool PREFIX_Funktion(integer $InstanzID, string $Wert);`, Beispiele mit der Instanz-ID `12345` und Leerzeichen nach Kommas.
  - **4. Einrichten der Instanzen:** Die Tabelle der Eigenschaften enthält die Spalten `Eigenschaft` (Beschriftung im Formular) | `Name` (Property-Name) | `Typ` | `Standardwert` | `Beschreibung`, damit Nutzer `IPS_SetProperty` verwenden können. Wertebereiche, Bedeutung von Integer-Auswahlwerten (z.B. `0` = Ping, `1` = Bedingung) und ein Beispiel mit `IPS_SetProperty` + `IPS_ApplyChanges` angeben. Werden Eigenschaften eines übergeordneten Moduls (z.B. Client Socket) benötigt oder von der Instanz verwaltet, darauf hinweisen.
  - **7. PHP-Befehlsreferenz:** Für jeden Parameter genau beschreiben, welche Werte erwartet werden und woher der Nutzer sie bekommt (z.B. welcher Teil einer URL eine ID ist, typische Präfixe, häufige Verwechslungen), welche Parameterkombinationen zulässig sind und was der Rückgabewert tatsächlich aussagt. Beispiele mit echten, getesteten Werten.
  - Reine Test- oder Entwicklerfunktionen (z.B. Senden beliebiger Rohbefehle) gehören nicht in die Endanwender-Dokumentation; sie bleiben im Code.
  - Dokumentiertes Verhalten vorher live prüfen. Nicht geprüftes Verhalten als solches kennzeichnen oder weglassen. Links in die Symcon-Dokumentation über den MCP-Server (`symcon_documentation`) verifizieren.
  - **Screenshots zur Installation und Anlage** (Standardbilder, bleiben bestehen und werden bei Bedarf nur erneuert, wenn sich die Konsole sichtbar ändert):
    - `imgs/install.png` (Haupt-README, **3. Software-Installation**): Konsole mit rot markiertem Module-Store-Symbol (Warenkorb) und rot markiertem Suchfeld mit dem vollständigen Modul- bzw. Library-Namen (die Store-Suche findet nur den genauen Namen, Teilwörter liefern nichts). Dazu ein Satz, wie das Modul über den Module Store hinzugefügt wird. **Nur der Module Store**: keine Alternativen wie Modulverwaltung mit GitHub-Adresse beschreiben, auch nicht vor der Store-Veröffentlichung (Nutzer, 2026-12-03). Ist die Library noch nicht im Store, bleibt `install.png` ein Platzhalter und wird nach der Veröffentlichung aufgenommen.
    - `imgs/create.png` (**4. Einrichten der Instanzen**): Dialog „Instanz hinzufügen“ mit rot markiertem Titel, Hersteller-Filter, Schnellfilter und dem `+`-Symbol. Dazu ein Satz, wo die Instanz zu finden ist (Hersteller bzw. Schnellfilter). Bei Libraries mit mehreren ähnlichen Modulen reicht ein gemeinsames Bild.
    - `imgs/config.png` im `imgs`-Ordner des jeweiligen Moduls (**4. Einrichten der Instanzen**): Instanzkonfiguration, siehe „Screenshots Konfiguration“. Passende ältere Bilder (z. B. `conf1.png`) werden übernommen und in `config.png` umbenannt.
  - **Screenshots der Kachel Visualisierung** (eingebunden unter „Kachel Visualisierung“) zeigen die **ganze Instanz**, nicht einzelne Variablen-Kacheln:
    - `imgs/tile_list.png` (immer): die maximierte Instanz-Kachel in der Darstellung `Liste` mit allen Variablen.
    - `imgs/tile_instance.png` (nur bei besonderer Darstellung): die Instanz-Kachel im Raster, wenn sie sich von der Liste unterscheidet, z. B. eigene HTML-Kachel des Moduls, Kacheltypen wie Mediaplayer, Rollladen oder Licht, oder `Einzelnes Element` (Instanzen mit nur einer Variable). Eigene Instanz-Kacheln (HTML-SDK) immer in drei Rastergrößen aufnehmen: 1 × 1, 3 × 2 und 7 × 4 (Größe der Kachel über den Link in der Testkategorie einstellen), damit die Größenstufen der Kachel sichtbar sind; Dateinamen `tile_instance_1x1.png`, `tile_instance_3x2.png`, `tile_instance_7x4.png`. Andere Kacheltypen vorher auf eine passende Größe bringen (z. B. 2 × 2). Entspricht die Kachel der Liste, entfällt dieses Bild.
    - `imgs/tile_html.png` (zusätzlich bei Variablen mit Darstellung HTML-Box bzw. WebView): In der Liste erscheinen sie nur als Symbol zum Öffnen. Daher jede solche Variable zusätzlich als einzelne Kachel in passender Größe aufnehmen (Tabellen: volle Breite 4 Spalten, Höhe nach Inhalt, z. B. 4 × 3), über einen zweiten Link in der Testkategorie. Leerraum unter dem Inhalt abschneiden (`crop-dialog.ps1` funktioniert auch für Kacheln). Bei mehreren solchen Variablen `tile_html_<Ident>.png`. Ist die Liste dadurch nichtssagend (Instanz hat nur diese eine Variable), entfällt `tile_list.png`.
    - Nicht zum Modul gehörende Objekte unterhalb der Instanz (Testvariablen, Skripte des Nutzers) vor der Aufnahme nach Rückfrage ausblenden (`IPS_SetHidden`), nicht löschen.
    - `symcon_tile_preview` (`object_ids`, `theme` light/dark, `tile_width`/`tile_height` 100–1200 px) eignet sich dafür nicht: Instanzen erscheinen dort nur als ihre eigene HTML-Kachel, ohne eigene HTML-Kachel bleibt sie leer. Die Vorschau taugt zum Prüfen einzelner Variablen-Kacheln (Symbole, Suffix, Farben) und von HTML-Kacheln. Für die Instanz-Liste die echte Kachel-Visualisierung (`http://127.0.0.1:3777/tile/`) verwenden. Sie zeigt nur Objekte unterhalb ihrer Basis-Kategorie. Direkt aufrufbar ist sie mit der Instanz-ID der Kachel-Visualisierung und optional der Ziel-Kategorie im Hash: `http://127.0.0.1:3777/tile/#/<VisuID>/<KategorieID>` öffnet ohne Klicks die Kategorie (live geprüft, Symcon 9.1). Das gilt nur für die Kachel-Visualisierung, nicht für das klassische WebFront (dort wählt der Hash nur das WebFront, siehe „Screenshots WebFront“). Eine Testkategorie unterhalb der Basis anlegen (nach Rückfrage; IDs in `CLAUDE.local.md`) und darin **einen** Link, der nacheinander per `IPS_SetLinkTargetID` auf die Instanzen zeigt und per `IPS_SetName` den Instanznamen bekommt. Größe und Position der Kachel gehören zum Link und bleiben so erhalten.
    - Aufnahme mit `.claude-rules/tools/tile-screenshot.mjs` (Node ≥ 22, Edge headless über das DevTools-Protokoll): Testkategorie direkt laden (`TILE_URL=http://127.0.0.1:3777/tile/#/<VisuID>/<KategorieID>`, `wait:12000`), Kachel maximieren, `shot`. Breite immer 1174 px. Mit Höhe 800 navigieren (bei anderer Höhe verschieben sich die Schaltflächen der Startseite) und erst vor dem Maximieren per `size:1174,3000` vergrößern. Danach `.claude-rules/tools/crop-dialog.ps1` schneidet den Dialog auf den Inhalt zu. Koordinaten vorher mit einem `shot` ermitteln. Vor der Aufnahme die Maus wegbewegen (`move`), sonst ist ein Symbol hervorgehoben. Ausgabepfad ohne Leerzeichen, danach in den Modulordner kopieren.
    - **Rastergröße der Instanz-Kachel** (1 × 1, 3 × 2, 7 × 4): Sie lässt sich nur in der Oberfläche der Kachel-Visualisierung einstellen und gehört zum Link. Bei 1174 × 800 (12 Spalten, Zelle ca. 95 px): Stift oben rechts (972,29), den Eck-Griff unten rechts der Karte per `drag` auf die Zielecke ziehen, Häkchen oben rechts (1074,28) speichert. Die Karte liegt dann bei 1 × 1 auf x 12–100, y 68–156, bei 3 × 2 auf x 12–293, y 68–253, bei 7 × 4 auf x 12–680, y 68–446. Zuschnitt auf die Karte plus 6 px Rand (7 × 4 ergibt ca. 680 × 390 px). Der Eck-Griff liegt nicht genau auf der Kartenecke, sondern etwas innen (3 × 2 bei 275,234, 7 × 4 bei 662,427; OpCache). In 1 × 1 gibt es keinen Eck-Griff: dort im Bearbeitungsmodus auf die Kachelmitte klicken, ein Dialog mit Reglern für Breite und Höhe öffnet sich (MAP5000). Koordinaten vor der Aufnahme mit einem `shot` prüfen (YouTubeMusic, 2026-12-13).
  - **Screenshots WebFront** (`imgs/webfront.png`, unter „WebFront Visualisierung“): ein eigenes WebFront für Screenshots mit derselben Basis-Kategorie wie die Kachel-Visualisierung nutzen (IDs in `CLAUDE.local.md`), dann gelten dieselben Links. Aufruf `http://127.0.0.1:3777/#<WebFront-ID>` (der Hash wählt nur das WebFront, Unterseiten per Mausklick auf den Reiter, ein JavaScript-`click()` wechselt nicht; passen nicht alle Reiter in die Breite, erst über die Pfeile in der Reiterleiste weiterblättern), Breite ca. 700 px, Aufnahme mit `shotel:<Name>:<Titel>` (Rahmen `.ipsInstance` mit diesem Titel).
  - **Screenshots Konfiguration** (`imgs/config.png`, unter „4. Einrichten der Instanzen“): Die Konsole (`http://127.0.0.1:3777/console/`) ist lokal ohne Anmeldung erreichbar. Objektbaum öffnen, ID-Suche, Instanz-ID eingeben und Enter öffnet direkt die Instanzkonfiguration. `.claude-rules/tools/crop-config.ps1` schneidet von der Statuszeile bis zum Trennbalken vor den Aktionen; bei schmalen Formularen rechts auf ca. 500 px kürzen. Dabei auf Umbrüche achten (Breite im `form.json` an der längsten Übersetzung ausrichten). Nach Möglichkeit auch den Aktionsbereich (Buttons, Webhook-Adressen, Popup-Buttons) mit aufnehmen, ohne den Spendenbereich: `crop-config.ps1 -Bottom <y>` schneidet bis zur Zeile `y` des Originals (mit einem `shot` die Zeile zwischen letztem Button und Spendentext ermitteln), `-Width <px>` verbreitert den Ausschnitt, wenn lange Hinweistexte sonst abgeschnitten werden. Sensible Werte darin (z. B. IP-Adressen, Hostnamen) maskieren.
  - **Headless-Browser:** Edge gibt beim Beenden nicht alle Kindprozesse frei. Bleiben Prozesse mit dem Profil hängen, verbindet sich der nächste Lauf ggf. mit dem alten Browser (falsche Seite, z.B. Konsole statt WebFront). Das Skript beendet deshalb am Ende alle Edge-Prozesse mit seinem Profilpfad und nutzt einen zufälligen Debug-Port, damit parallele Sitzungen nicht kollidieren.
    - Jedes Bild vor dem Einbinden ansehen. Die Bilder zeigen echte Werte; vorher mit dem Nutzer klären, ob sensible Werte (Passwörter, externe IPs, Seriennummern, Namen) enthalten sein dürfen. Freigegebene Maskierung (z.B. rote Balken über Namen und Rufnummern ab der dritten Ziffer) in allen Bildern derselben Daten gleich anwenden.
    - Beschreibungstext an das Bild angleichen (z. B. zeigen boolesche Variablen ohne Aktion einen An/Aus-Wert statt eines Schalters, HTML-Boxen und Bilder erscheinen in der Liste als Symbol zum Öffnen).
  - Jede für Nutzer sichtbare Änderung erhält einen Eintrag im Changelog der Haupt-README.
  - **Aufbau eines Changelog-Abschnitts** (gruppiert, damit er im Forum schnell lesbar ist):
    1. Hinweisbox `> [!IMPORTANT]` mit allem, was Nutzer beim Update beachten müssen (geänderte Voraussetzungen, umbenannte Funktionen, geändertes Verhalten). Bis zum Release in `STATUS.md` sammeln.
    2. **Neue Module**: je Modul eine Zeile mit Link zur Modul-README und kurzer Funktionsbeschreibung.
    3. **Neue Funktionen und Aktionen**: pro Instanz (Modul) eine Zeile mit allen neuen Funktionen.
    4. **Neue Statusvariablen**: pro Gerät bzw. Instanz eine Zeile.
    5. **Geändertes Verhalten**: z. B. neue Statuscodes, andere Darstellung, automatisches Neuverbinden. Interna wie Migrationen nur allgemein („werden beim Update übernommen“).
    6. **Behobene falsche Werte in Statusvariablen**: falsche Werte bzw. Wertzuweisungen aufzählen.
    7. **Fehlerbehebungen** am Ende.
  - Gruppen als fette Zeile, leere Gruppen entfallen. Bei wenigen Einträgen darf eine Version auch eine einfache Liste bleiben.
  - Einträge beschreiben die Wirkung für den Nutzer, nicht den Code. Einzelne neue Werte einer Aufzählung nicht als eigene Zeile („Geschirrspüler: Betriebszustand `Bereit`“), sondern zusammengefasst als behobener Wert („Zustände, die der Controller meldet, wurden teilweise nicht angezeigt“) oder weglassen.
  - Rein organisatorische und interne Änderungen gehören nicht in den Changelog: Lizenz, Doku-Umbau, Repo-Struktur, Unit-Tests, Refactoring und Protokolldetails ohne sichtbare Wirkung (z. B. ein zusätzlich gesendeter Header).
  - Die Symcon Rust-Edition (Rust-Versionen) und Symcon 10 sind interne Testversionen. Sie werden in READMEs, Anleitungen, Changelogs und anderen Texten für Nutzer nicht erwähnt, weder als Voraussetzung noch als Grund einer Änderung („Anpassung für die Rust-Edition“, „ab Symcon 10“). Die Änderung wird ohne diesen Bezug beschrieben oder entfällt.
