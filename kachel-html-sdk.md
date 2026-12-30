# Eigene Instanz-Kacheln (HTML-SDK, Kachel-Visualisierung)

Ergänzung zu `symcon-module-rules.md`. Gilt für Module mit eigener HTML-Kachel (`SetVisualizationType(1)`, `GetVisualizationTile()`), die die Kachel-Visualisierung als iframe unter `/visu/<InstanzID>` lädt.

Das einheitliche Aussehen (Visu-Farben, Chips, Anordnung, Balken, Größenstufen, Screenshots) regelt `kachel-design.md`; vor Arbeiten am Aussehen einer Kachel lesen.

## Maximierte Kachel nur mit Visualisierungstyp 2 (ab 9.1)

**Fehlerbild:** Die eigene HTML-Kachel erscheint im Raster, maximiert zeigt die Visu aber nicht das HTML der Kachel.

**Ursache:** `SetVisualizationType(1)` (`INSTANCE_VISUALIZATION_TYPE_HTML`) gilt nur für die Kachel im Raster. Für HTML auch im Vollbild gibt es ab Symcon 9.1 den Typ 2 (`INSTANCE_VISUALIZATION_TYPE_HTML_FULLSCREEN`).

**Umsetzung:** Die Werte als eigene Klassenkonstanten ablegen und die Kernel-Konstante nur per `defined()` zur Erkennung der Version nutzen (siehe Regel „Kernel-Konstanten und Mindestversion“ in `symcon-module-rules.md`; vor 9.1 fehlt die Konstante, ein direkter Zugriff wäre ein Fatal Error):

```php
private const VisualizationTypeHTML = 1;
private const VisualizationTypeHTMLFullscreen = 2;

$this->SetVisualizationType(defined('INSTANCE_VISUALIZATION_TYPE_HTML_FULLSCREEN') ? self::VisualizationTypeHTMLFullscreen : self::VisualizationTypeHTML);
```

Mit Typ 2 greift beim Maximieren auch der „Zurück“-Fehler (nächster Abschnitt); den Workaround deshalb immer einbauen. Live geprüft (Symcon 9.1, BVIP Cam Images, 2026-11-30): maximiert bedienbar, ein „Zurück“ schließt den Dialog.

**Keine Eigenschaft zum Abschalten der eigenen Kachel** (Nutzer, 2026-12-19, Bring): Ob die eigene Kachel oder die Liste der Statusvariablen erscheint, stellt der Nutzer in der Visualisierung an der Kachel ein. Den Visualisierungstyp immer setzen; eine vorhandene Eigenschaft dafür entfällt (mit Hinweis im Changelog).

## Browser-„Zurück“ schließt die maximierte Kachel nicht

**Fehlerbild:** Nach dem Maximieren einer eigenen HTML-Kachel schließt das erste „Zurück“ im Browser den Dialog nicht. Stattdessen überlagert der Titel der Visu den Inhalt der Kachel. Erst ein weiteres „Zurück“ schließt den Dialog. Normale Kacheln (ohne eigenes HTML) sind nicht betroffen. Beobachtet an FritzBox und YouTube Music (Symcon 9.1, Chrome).

**Ursache:** Beim Maximieren setzt die Visu die `src` des **vorhandenen** iframes neu. Dabei ändert sich nur der Parameter `margintop` (Raster `15`, maximiert `60`). Das legt einen eigenen Eintrag im Browserverlauf an. Das erste „Zurück“ lädt deshalb nur den alten iframe-Inhalt (Navigationstyp `back_forward`, `margintop=15`), statt den Dialog zu schließen. Eigentlich ein Fehler der Kachel-Visualisierung (Meldung an Symcon steht aus).

**Workaround:** Ganz am Anfang des Kachel-Skripts, vor allem anderen, prüfen, ob der Inhalt per „Zurück“ geladen wurde und nicht mehr zur aktuellen Adresse des iframes passt. Dann selbst einen Schritt weiter zurückgehen und den Rest des Skripts nicht ausführen:

```js
(function () {
  'use strict';
  try {
    const nav = performance.getEntriesByType('navigation')[0];
    const frame = window.frameElement;
    if (nav && nav.type === 'back_forward' && frame && frame.src &&
        new URL(frame.src, location.href).search !== location.search) {
      history.back();
      return;
    }
  } catch (e) { /* ohne Zugriff auf das iframe: nichts tun */ }
  // … restliches Kachel-Skript
})();
```

Danach schließt ein einziges „Zurück“ den Dialog. Geprüft in Chrome: Kachel maximieren, in die Kachel klicken, Zurück. Referenzumsetzung: FritzBox, `libs/tile/tile.js`.

## Fehlermeldungen der Visu über einer HTML-Kachel nicht bedienbar

**Fehlerbild:** Erzeugt eine Bedienaktion der Kachel eine Fehlermeldung (rote Leiste unten, „Fehler bei …“), lässt sich die Meldung nicht schließen, solange die (maximierte) HTML-Kachel darunter liegt. Klicks auf „Mehr“ oder das X kommen nicht an.

**Ursache:** Die Kachel-Visualisierung ist eine Flutter-Web-App und zeichnet ihre Oberfläche (auch die Fehlermeldung) in ein Canvas. Die HTML-Kachel ist ein echtes iframe darüber. Sichtbar liegt die Meldung oben, den Klick erhält aber das iframe (`document.elementFromPoint` an der Stelle des X liefert das iframe). In Chrome nachgestellt (2026-11-17, FritzBox Host Filter). Fehler der Kachel-Visualisierung, aus der Kachel nicht zu beheben (ein iframe kann Klicks nicht an die Flutter-Oberfläche weitergeben). Meldung an Symcon steht aus.

**Umgang:** Fehler, die vorhersehbar sind, schon in der Kachel vermeiden (z. B. nicht zulässige Auswahl gar nicht anbieten), statt sie per Fehlermeldung zu melden. Abhilfe für Nutzer: Kachel verkleinern oder schließen.

## Kachel selbst maximiert öffnen und wieder schließen

- Eine Kachel kann sich per `openObject(<eigene InstanzID>)` selbst maximiert öffnen (ab Symcon 9.0). Auslöser ist ein Ereignis der Instanz per `UpdateVisualizationValue`. Nur Clients, auf denen die Kachel gerade sichtbar ist, erhalten das Ereignis.
- Die neu geöffnete, maximierte Kachel ist ein eigenes iframe. Sie erhält das Ereignis nicht, sondern nur die Daten aus `GetVisualizationTile()`. Was sie zeigen soll, gehört deshalb mit Zeitstempel in diese Daten. Sie übernimmt es nur, wenn es frisch ist (z. B. höchstens 15 s alt).
- Schließen per `history.back()`, aber nur, wenn `window.top.location.hash` noch dem Stand beim Öffnen entspricht (der Nutzer hat nicht weiter navigiert).
- Per `openObject` geöffnet erkennt die Kachel an `window.top.location.hash`, der dann auf `/<InstanzID>` endet (manuell maximiert endet er auf die ID des Links). Nur so geöffnete Kacheln dürfen die Anzeige aus ihren ersten Daten übernehmen: Beim Schließen des Dialogs baut die Visu die Kachel im Raster neu auf (neues iframe). Übernimmt diese die noch frische Anzeige, geht sie beim nächsten `history.back()` einen Schritt zu weit zurück.
- Referenzumsetzung: FritzBox Anrufmonitor, `FritzBox Callmonitor/tile.js` (Eigenschaft `OpenTileOnRing`: Vollbild bei eingehendem Anruf, schließt sich wieder, sobald er nicht mehr klingelt). Das Ereignis erst nach den neuen Daten der Kachel senden (gleicher Ablauf, z. B. direkt nach `PushTile`), sonst findet die Kachel den Anruf noch nicht.

## Neuzeichnen ohne Springen

Wird die Kachel bei neuen Daten per `innerHTML` neu aufgebaut, springen scrollbare Listen nach oben (z. B. nach jeder Bedienung). Vor dem Neuzeichnen `scrollTop`/`scrollLeft` der scrollbaren Bereiche merken und danach wiederherstellen, wenn Anzahl und Reihenfolge der Bereiche gleich geblieben sind. Referenzumsetzung: FritzBox, `libs/tile/tile.js` (`FB.draw`).

## Übersetzung: nur beim ersten Laden automatisch

Die Visu wendet `translateHTML()` nur einmal beim ersten Laden auf das ganze Dokument an: Jeder sichtbare Text, der als Schlüssel in der `locale.json` des Moduls steht, wird dabei übersetzt, auch Daten wie Werte oder Gerätenamen (z. B. `Up` → `Verbunden`, ein Gerät „Guest“ → „Gast“). Daten per `UpdateVisualizationValue` übersetzt sie nicht, denn sie weiß nicht, was gesendet wird. Zeichnet die Kachel sofort aus eingebetteten Daten, sieht die Anzeige nach dem ersten Update anders aus als beim Laden.

Vorgehen:

- `GetVisualizationTile` liefert die **Basis** (Gerüst, Stil, Skript). Daten dürfen eingebettet sein (JSON in einem `<script>`, dort übersetzt `translateHTML` nichts), werden in der Visu aber **nicht** sofort gezeichnet.
- Ist `requestAction` vorhanden (Visu), fordert die Kachel beim Start die Daten an (`requestAction('TileReload', true)`), das Modul antwortet mit `UpdateVisualizationValue` (`PushTile`), und erst dann wird gezeichnet. So entsteht jede Anzeige auf demselben Weg. Neuzeichnen bei Größenwechsel erst danach.
- `UpdateVisualizationValue` erreicht **alle** offenen Kacheln der Instanz, auch die Antwort auf eine Anfrage einer einzelnen Kachel. Liefert das Modul Daten nach Auswahl (z. B. Verlaufsdaten je Messwert), darf eine Antwort nur die enthaltenen Teile ersetzen, nie den ganzen Bestand; sonst verdrängen sich zwei Browser mit verschiedener Auswahl gegenseitig die Daten und fordern sie endlos neu an (live 2026-12-30, UPS: 661 Anfragen in 40 s). Mit zwei Browsern und verschiedener Auswahl testen. Das Alter von Daten ab dem Empfang im Browser zählen, nicht aus Server- und Browserzeit.
- Ohne Visu (z. B. `symcon_tile_preview`, kein `requestAction`) bzw. wenn nach 2 s keine Antwort kam, aus den eingebetteten Daten zeichnen.
- Jedes Kachel-Modul muss die Aktion zum Nachladen beantworten, sonst erscheint eine Fehlermeldung über der Kachel.
- Eigene Texte und formatierte Werte von Variablen in `handleMessage` bzw. beim Zeichnen selbst mit `translate()` übersetzen (Werte mit Darstellung sind schon übersetzt, `translate()` gibt sie unverändert zurück). Werte, die eine Übersetzung brauchen, bekommen am besten zusätzlich eine Darstellung.
- Referenzumsetzung: FritzBox, `libs/tile/tile.js` (`firstDraw`, `FB.T`, `FB.vtext`) und `libs/FritzBoxTile.php` (`ProcessTileAction`, `PushTile`).

## Dunkles Design: Kachel fast schwarz statt in der Kartenfarbe

**Ursache:** `color-scheme` an `html`/`:root` (CSS oder `documentElement.style.colorScheme`). Weicht es von der Seite der Visu ab (dort `normal`), zeichnet der Browser das iframe deckend mit seiner Standardfarbe (dunkel `rgb(18,18,18)`), auch bei `background: transparent`. Im hellen Design fällt es nicht auf, weil beides weiß ist (live gemessen 2026-12-13).

**Regel:** `color-scheme` nur an Eingabefeldern setzen (`select, input { color-scheme: … }`), nie an der ganzen Seite; per Quelltext-Test absichern. In `symcon_tile_preview` ist der Unterschied nicht sicher zu sehen, dunkles Design in der echten Visu prüfen.

## Symcon-App (Android): Kachel lässt sich zoomen und verschieben

Live gefunden 2026-12-18 (SqueezeBox, Symcon 10.0, App unter Android). In Chrome mit Handy-Ansicht lässt sich nichts davon nachstellen; gemessen wurde mit einer vorübergehenden Anzeige in der Kachel (`window.innerWidth/innerHeight`, `visualViewport` mit `width`, `height`, `offsetLeft`, `offsetTop`, `scale`, dazu `scrollTop` von `html`, `body` und Inhalt; Abweichungen mit Uhrzeit merken, weil sich die Anzeige teils selbst zurückstellt).

- **Zoom:** Die App vergrößert eine HTML-Kachel mit der Zwei-Finger-Geste (`visualViewport.scale` 1,71) und verschiebt dann den Ausschnitt; die Überschrift der Visu bleibt stehen, der Inhalt liegt darunter. Abhilfe (vom Nutzer bestätigt): im `viewport` `minimum-scale=1, maximum-scale=1, user-scalable=no`, in CSS `html, body { touch-action: pan-x pan-y; }` und im Skript `touchstart`/`touchmove` mit mehr als einem Finger per `preventDefault()` abfangen (`{ passive: false, capture: true }`).
- **Ausschnitt kleiner als die Kachel:** Auch ohne Zoom zeigt die App teils nur einen Teil der Kachel (`innerHeight` 431, `visualViewport.height` 323) und lässt ihn mit dem Finger verschieben (`offsetTop` bis 109), vor allem beim Wischen über Bereiche, die selbst nicht scrollen (Kopfzeile, Chips). `scrollTop` bleibt überall 0. Die Ursache des kleineren Ausschnitts ist nicht geklärt. Abhilfe (vom Nutzer bestätigt): Der Inhalt folgt dem Ausschnitt, `document.body.style.transform = 'translate(' + offsetLeft + 'px,' + offsetTop + 'px)'` bei `scroll` und `resize` von `window.visualViewport`.
- **Nicht geholfen bzw. geschadet:** `overflow: clip`, `overscroll-behavior`, `body { position: fixed }`, ein Zurücksetzen der Scrollposition per Skript und `touch-action: pan-x` auf den Chips. Danach gingen Drag & Drop und das Scrollen der Listen am Handy nicht mehr. Gesten deshalb nicht pauschal sperren.
- **Drag & Drop mit dem Finger:** Pointer-Ereignisse bricht der Browser bei Berührung ab (`pointercancel`), sobald er scrollen könnte. Für den Finger `touchstart`/`touchmove`/`touchend`/`touchcancel` verwenden (Ziehen erst nach Halten, dann `preventDefault()`), Pointer-Ereignisse nur für Maus und Stift (`pointerType !== 'touch'`).
- **Größen am Handy:** Eine 3×2-Kachel ist dort rund 245 Punkte hoch (eine Zeile etwa 124), am Rechner über 300. Schwellen für Größenstufen an beiden Geräten prüfen. Zeichnet die Kachel nur beim Wechsel der Größenstufe neu, bemerkt sie das Drehen des Handys nicht; Teile, die an der Breite hängen, per `ResizeObserver` neu zeichnen.
- **Zustand geht beim Größenwechsel verloren:** Die Visu lädt die Kachel beim Maximieren und Zurück neu. Pfad, Suchtext und Scrollposition deshalb in `sessionStorage` merken (Schlüssel mit Instanz-ID) und beim Laden wiederherstellen.
