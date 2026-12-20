# Design eigener Instanz-Kacheln (HTML-SDK)

Ergänzung zu `kachel-html-sdk.md` (technisches Verhalten). Hier steht das einheitliche Aussehen aller eigenen HTML-Kacheln. Ziel: Jede Kachel folgt den Einstellungen der Visualisierung des Nutzers (Farben, hell/dunkel) und sieht in allen Libraries gleich aus: gleiche Chips, gleiche Anordnung, gleiche Balken. Diese Datei vor jeder Arbeit an Aussehen oder Aufbau einer Kachel lesen.

Referenzumsetzung: FritzBox, `libs/tile/` (`tile.html`, `tile.css`, `tile.js`) und `libs/FritzBoxTile.php`. Gleich aufgebaut: MAP5000, Omada Controller, HomematicExtended (Listen-Kacheln), OpCache. Neue Libraries übernehmen diese Dateien und ändern nur das Präfix des Namensraums (`FB` → eigenes Kürzel).

## Farben: nur Variablen der Visualisierung

- Jede Farbe kommt aus den CSS-Variablen, die die Kachel-Visualisierung in das iframe setzt. Feste Farben (Hex, `rgb()`) stehen nur als Rückfallwert in `var(--…, #…)` für die Vorschau ohne Visu.
- Abbildung im `:root` (Namen wie in der Referenz):

| Eigene Variable | Quelle | Einsatz |
| --- | --- | --- |
| `--accent` | `--accent-color` | aktive Chips, Schalter an, Hauptschaltfläche, Hervorhebung |
| `--on-accent` | `--on-accent-color` | Schrift auf Akzentflächen |
| `--text` | `--content-color` | Schrift |
| `--card` | `--card-color` | Dialoge, Knopf im Schalter |
| `--on-light` / `--on-dark` | `--on-light-card-color` / `--on-dark-card-color` | Schrift auf eigenen hellen/dunklen Flächen (z. B. Farbe aus einer Darstellung) |
| `--chart` | `--chart-color` (Rückfall `--accent`) | Balken, Diagramme |
| `--disabled` | `--disabled-color` | nicht bedienbar, offline |
| `--error` / `--on-error` | `--error-color` / `--on-error-color` | Alarm, Fehler, Gefahr |

- Abstufungen nur per `color-mix()` aus `--text`: `--muted` 60 % (Nebentext), `--surface` 7 % (Zeilen, Chips, Eingabefelder), `--line` 18 % (Rahmen, Trennlinien, Balkenhintergrund), Gruppenhintergrund 4 %.
- **Bedienung oder Bedeutung** (nach WwxTileVisu, Nutzer 2026-12-13): Die Akzentfarbe zeigt Bedienung (gewählt, an). Ein Zustand oder eine Bedeutung trägt seine Zustandsfarbe, nicht die Akzentfarbe (OK ist grün, nicht Akzent). Das Design der Visu geht immer vor: Fehler bleibt `--error`.

| Zustand | Variable | Standard | Beispiele |
| --- | --- | --- | --- |
| Fehler | `--error` | `--error-color` der Visu | Fehler, Alarm, Sperrung, offline |
| Warnung | `--warning` | Gelb | Warnung, schwache Batterie, schwacher Empfang |
| Ereignis | `--event` | Orange | dringender Hinweis, „Heute“ |
| OK | `--ok` | Grün | in Ordnung, erreichbar, verbunden |
| Info | `--info` | Blau | Hinweis, Aufgabe |
| Neutral | `--neutral` | `--muted` | unbestimmt, ohne Bewertung |

- **Vorrang der Darstellung** (Nutzer, 2026-12-13): Zeigt die Kachel den Wert einer Variable an, hat die Farbe aus deren Darstellung (Farbe der Option bzw. des Intervalls, eigene vor Standard) Vorrang vor den Zustandsfarben dieser Regeln. Die Zustandsfarben gelten nur, wenn die Darstellung keine Farbe liefert oder die Kachel einen eigenen Zustand ohne Variable zeigt.
- Die festen Standardfarben stehen nur als Variablen im `:root` von `tile.css`, nicht verstreut im CSS.
- Im CSS die Rolle verwenden (`.ok`, `.warning`, `.error` …), nicht den Farbton (`.green`), damit eine geänderte Bedeutung überall folgt.
- Schrift auf voller Zustandsfarbe: `--on-error` bei Fehler, sonst dunkel oder weiß je nach Helligkeit der Farbe. Getönt (Hintergrund ca. 16 % der Farbe, Schrift in der Farbe) für nicht gewählte oder ruhige Zustände.
- Hintergrund von `html`/`body` bleibt `transparent`, die Karte zeichnet die Visu.

## Schrift und Maße

- `font: 14px/1.35 Poppins, -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif` (Schrift der Visu).
- Nebentext 12 px, Chips und Badges 11,5–12,5 px, Gruppenüberschrift 12 px in Großbuchstaben mit `letter-spacing: .06em` in `--muted`.
- Radien: 8 px (Schaltflächen, Eingabefelder), 10 px (Zeilen), 12 px (Gruppen, Dialoge), 999 px (Chips, Badges, Schalter).
- Innenabstand der Kachel `8px 12px 12px`, Abstand zwischen Bereichen 8 px.
- Oben rechts bleibt Platz für den Maximieren-Pfeil der Visu (`--corner: 34px`, 0, wenn die Visu den Titel zeigt).
- Symbole: Material-SVG wie in der Referenz bzw. `/icons.js` der Visu, Größe passend zur Zeile (≈ 18–22 px), Farbe `currentColor`.

## Größenstufen

- `tile.js` setzt eine Klasse an `#app`: `size-mini`, `size-compact`, `size-wide`, `size-full`.
- Standardschwellen (Breite × Höhe des iframes): `mini` unter 250 × 160, `wide` ab 560 × 300, `full` ab 880 × 520, dazwischen `compact`.
- Abweichende Schwellen oder weniger Stufen sind erlaubt, wenn der Inhalt es verlangt (z. B. ein Diagramm braucht mehr Höhe). Den Grund im Code kommentieren. Die Namen der Klassen bleiben gleich.
- Rastergrößen zum Prüfen: 1 × 1 (mini), 3 × 2 (compact), 7 × 4 (wide), maximiert (full).
- Inhalt je Stufe:
  - `mini`: nur die wichtigste Kennzahl (KPI) mit kurzem Untertitel, keine Bedienung außer einem Hauptschalter.
  - In 1 × 1 (ca. 88 px Kartenhöhe) passt nur die Kennzahl. Der Untertitel `.kpi .sub` braucht `line-height: 1.3` und `padding-bottom: 2px`, sonst schneidet `overflow: hidden` die Unterlängen von Poppins ab (z. B. das „g“ in „Störung“; MAP5000, 2026-12-13).
  - `compact`: KPI oder kurze Liste, Chips nur, wenn sie in eine Zeile passen.
  - `wide` und `full`: vollständiger Aufbau (siehe unten).

## Aufbau

- **Kopf:** Die Visu zeigt den Titel der Kachel. Eigene Kennzahlen oder Badges stehen in der Kopfzeile links (`.head`), rechts bleibt der Platz für den Maximieren-Pfeil.
- **Zwei Spalten ab `wide`** (`.cols`): links (`.col.side`, 34 %) KPI groß (`.kpi .big`) mit Untertitel und darunter die Zusammenfassung (Legende mit Zählern, Schalter); rechts (`.col.main`) der Hauptinhalt (Liste, Plan) in einer Gruppe.
- **Gruppen** (`.group`): Kasten mit Rahmen `--line`, Radius 12 px, Überschrift `.ghead` (Großbuchstaben, `--muted`). Aktionen einer Gruppe (z. B. „Alle quittieren“, Neu laden) stehen rechts in der Überschrift als `.tool`.
- **Stand und Neu laden:** „↻ Stand <Uhrzeit>“ unter der Zusammenfassung links bzw. als `.tool` in der Gruppenüberschrift. Nicht als einzelnes Symbol oben rechts (dort liegt der Maximieren-Pfeil).
- **Hinweise** (`.notice`) unten über die ganze Breite, verschwinden nach einigen Sekunden. **Sicherheitsabfragen** als `.dialog` innerhalb der Kachel.
- **Keine Zierstreifen** (Nutzer, 2026-12-19, Bring): Kacheln, Gruppen und Zeilen bekommen keinen farbigen Streifen am Rand als Schmuck, nirgends in der Kachel. Ein Strich mit Bedeutung bleibt erlaubt (Akzentstrich für neue Einträge, `.row.new`).

## Listen mit Filter und Suche

Feste Anordnung in der ersten Zeile der Gruppe:

| Position | Element |
| --- | --- |
| links | Auswahl-Chips (`.seg`), bei mehreren Filtern mehrere `.seg` nebeneinander |
| rechts | Suchfeld (`input`, Platzhalter „Suchen“) |
| zweite Zeile links | „Einträge“ mit Auswahl der Listenlänge, rechts daneben ggf. Sortierung |

- Passt die Zeile nicht, bricht sie um; die Suche bleibt rechtsbündig. Die Chip-Gruppe bleibt einzeilig und scrollt seitlich.
- Gleiche Filter in der linken Zusammenfassung (Legende mit Zählern) und als Chips sind dieselbe Auswahl (Klick auf die Legende setzt den Chip).
- Zeilen (`.row`): Symbol bzw. Statuspunkt links (`.dot`, `.ico`), Name fett (`.l1`) mit Nebenzeile (`.l2`, `--muted`), rechts Werte und Aktionen (`.side`). Neue Einträge mit Akzentstrich links (`.row.new`), offline/inaktiv in `--disabled`.
- Auswahl (Filter, Listenlänge) je Instanz im `localStorage` merken.

## Bausteine

| Baustein | Klasse | Aussehen |
| --- | --- | --- |
| Auswahl-Chips | `.seg` mit `button` | Pill-Gruppe auf `--surface`, aktiver Chip gefüllt `--accent`/`--on-accent`. Einzeln stehende Pills nur für Kennzeichen, nicht für eine Auswahl |
| Kennzeichen | `.badge` | Pill 11,5 px auf `--surface`; `.accent`, `.error`, `.off` |
| Statuspunkt | `.dot` | 9 px, Zustandsfarbe nach Rolle (`.ok`, `.warning`, `.error` …), `.on` Akzent nur für „eingeschaltet“, sonst `--disabled` |
| Schalter | `.toggle` | Pill mit Knopf, an = `--accent` (oder Farbe der Darstellung über `--sw`) |
| Schaltfläche | `.btn` (Symbol), `.tool` (Text) | `.tool.primary` gefüllt Akzent, `.tool.danger` gefüllt Fehler; große gefüllte Buttons nur für die eine Hauptaktion |
| Balken | `.bar > i` | 6 px hoch, Radius 3 px, Hintergrund `--line`, Füllung `--chart` |
| Kennzahl | `.kpi .big` / `.sub` | groß, Schriftstärke 300; Alarmzustand in `--error` |

## Balken, Diagramme und Zeitpläne

- Fortschritt und Anteile: `.bar` (dünn). Ranglisten dürfen die Zeile als Balken hinterlegen (Füllung `--chart` mit geringer Deckkraft), Wert rechts.
- Säulendiagramme: Säulen in `--chart`, Achsenbeschriftung 11–12 px `--muted`, Maximum rechts oben, erstes/letztes Datum unten.
- Zeitpläne (Wochenplan, Wochenprogramm): Tage als Spalten Mo–So, Zeitachse links 00/06/12/18/24 in `--muted`. Der heutige Tag in der Kopfzeile als Pill auf `--surface` mit Akzentschrift. Werte in den Blöcken nur, wenn sie hineinpassen. Farbverläufe (z. B. Temperatur) aus der Darstellung der Variable, sonst `--accent`.

## Bedienbarkeit

- Ein Element ist nur bedienbar, wenn die zugehörige Variable eine Aktion hat und der Nutzer sie nicht deaktiviert hat; sonst abgedunkelt (`--disabled`) und ohne Klick.
- Farben und Symbole von Werten aus der wirksamen Darstellung der Variable übernehmen (eigene vor Standard).

## Erlaubte Abweichungen

- Medienplayer (z. B. YouTube Music): eigenes Layout mit Cover, Steuerung und Container-Queries ist erlaubt. Farben, Schrift, Chips, Schalter und Balken folgen trotzdem dieser Datei.
- Größenstufen nach Inhalt (siehe oben).
- Jede Abweichung im Code-Kommentar begründen.

## Screenshots

- Jede eigene Instanz-Kachel hat `imgs/tile_instance_1x1.png`, `imgs/tile_instance_3x2.png` und `imgs/tile_instance_7x4.png` (Aufnahme siehe `readme-regeln.md`).
- Alle drei in der Kachel-Visualisierung bei gleicher Fensterbreite (1174 px) aufnehmen, auf die Karte zuschneiden (mit Kartenrand), damit die Bilder aller Libraries gleich groß sind.
