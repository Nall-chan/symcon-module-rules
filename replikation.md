# Replikation: Verhalten von Modulen auf Master und Slave

Live gemessen am 2027-01-02 mit Symcon 10.0 (beide Systeme gleicher Stand): Master in Docker, Slave auf einer SymBox. Das Testmodul „Replikation Test“ enthält IO, Gerät und ein Gerät am Client Socket und protokolliert jeden Aufruf lokal. Was nicht selbst gemessen wurde, ist gekennzeichnet.

Die Funktionen `IPS_*Replication*` sind laut Symcon-Dokumentation nur für den internen Gebrauch und können sich ändern.

## Das Wichtigste für Module

1. Im StandBy den Status auf **106** setzen und nichts verbinden. Nur Instanzen im Status 106 bekommen beim Hochstufen ein `ApplyChanges`. Eine Instanz auf 102, 104 oder 201 erfährt vom Hochstufen nichts.
2. Die Prüfung gehört in `ApplyChanges`. Beim Hoch- und beim Herunterstufen ruft Symcon es auf, und die Prüfung liefert dann schon den neuen Zustand. Beim Herunterstufen muss `ApplyChanges` eine bestehende Verbindung selbst beenden.
3. Auf einem Slave legt `RegisterVariable…` nichts an, **auch nicht nach dem Hochstufen**. Code muss damit umgehen, dass ein eigenes Kindobjekt fehlt (Variable, Skript, Medium, Ereignis, Kategorie, Link, Unterinstanz).
4. Timer muss ein Modul im StandBy nicht abschalten. `MessageSink`, `RequestAction`, öffentliche Funktionen und der Datenfluss laufen dagegen weiter und müssen selbst auf StandBy prüfen.
5. Was nach dem Hochstufen gebraucht wird, gehört in ein Attribut. Buffer, Timer-Intervalle und die Zusammenfassung werden nicht übertragen.
6. Neue Module zuerst auf dem Slave installieren. Ein fehlendes Modul hält den ganzen Abgleich an.

```php
private function IsReplicationStandby(): bool
{
    return function_exists('IPS_IsReplicationActive')
        && IPS_IsReplicationActive()
        && IPS_GetReplicationMode() === 1 // StandBy
        && !IPS_IsReplicationFailoverActive();
}

public function ApplyChanges(): void
{
    parent::ApplyChanges();
    // Variablen, Nachrichten, Timer registrieren
    if ($this->IsReplicationStandby()) {
        // bestehende Verbindung beenden, abmelden, Abo kündigen
        $this->SetStatus(106); // IS_STANDBY
        return;
    }
    // verbinden, SetStatus(IS_ACTIVE)
}
```

## Zustände des Slaves

| Zustand | `IPS_IsReplicationActive` | `IPS_GetReplicationMode` | `IPS_IsReplicationFailoverActive` |
| --- | --- | --- | --- |
| Master oder Einzelsystem | `false` | 0 (ohne Bedeutung) | `false` |
| Slave im StandBy | `true` | 1 | `false` |
| Slave hochgestuft | `true` | 1 | `true` |
| Slave im Modus Parallel | `true` | 0 | `false` |

`IPS_IsReplicationActive` allein reicht als Prüfung nicht: Es bleibt auch nach dem Hochstufen `true`.

## Abgleich

Der Slave holt alle 5 Sekunden ein vollständiges Abbild des Masters (`IPS_GetSnapshot`) und gleicht sich an. Eigene Änderungen auf dem Slave macht der nächste Abgleich rückgängig.

| Was | Übertragen? | Bemerkung |
| --- | --- | --- |
| Objekte, Namen, „versteckt“ | ja | auf dem Slave angelegte Objekte werden gelöscht |
| Variablenwerte | ja | löst auf dem Slave `VM_UPDATE` aus |
| Eigenschaften | ja | danach läuft `ApplyChanges` auf dem Slave |
| Attribute | ja | ohne `ApplyChanges` und ohne sonstigen Aufruf im Modul |
| Skripte, Ereignisse, Medieninhalte | ja | |
| Übergeordnete Instanz (Datenfluss) | **nur beim Start des Slaves** | siehe unten |
| `ApplyChanges` auf dem Master ohne geänderte Eigenschaft | nein | der Slave bekommt kein `ApplyChanges` |
| `SetTimerInterval` auf dem Master | nein | das Intervall auf dem Slave stammt aus dessen eigenem `ApplyChanges` |
| `SetSummary` | nein | |
| Instanzstatus | nein | jedes System setzt ihn selbst |
| Buffer | nein (Nutzer) | auf dem Slave stand immer dessen eigener Wert |
| Module | nein | auf dem Slave selbst installieren |
| Dateien außerhalb von Skripten und Medien | nein | geprüft mit einer Datei im Ordner `user` |
| Archiv, vorhandene Werte | nein | der Slave zeichnet selbst auf, auch im StandBy |
| Archiv, Aufzeichnung neu eingeschaltet | nach einem Neustart des Slaves | vorher meldete `AC_GetLoggedValues` „Logging ist für diese Variable nicht verfügbar“ |

**Übergeordnete Instanz:** Instanzen, die im laufenden Betrieb auf dem Master angelegt wurden, standen auf dem Slave ohne übergeordnete Instanz da (`ConnectionID` 0). Auch Trennen und neu Verbinden auf dem Master kam nicht an, und nach dem Hochstufen fehlte die Verbindung weiter. `SendDataToParent` meldete „No parent instance was configured which could process our data“. Nach einem Neustart des Slaves waren alle Verbindungen da. Nach dem Anlegen oder Umhängen von Geräten, Splittern und IOs den Slave deshalb neu starten.

Das liegt am Abgleich selbst, nicht am Modul (gemessen mit Cutter und Register Variable am Client Socket, verbunden per `IPS_ConnectInstance`): Die `connectionID` steht im Abbild des Masters, der Slave übernimmt sie nicht. Das gilt auch, wenn die übergeordnete Instanz auf dem Slave schon vorhanden ist. Im Log des Slaves steht dazu nichts, `FM_CONNECT` kommt nicht an.

Ein `IPS_ConnectInstance` direkt auf dem Slave wirkt, löst dort `FM_CONNECT` aus und blieb über die nächsten Abgleiche bestehen (beobachtet 13 s). Der Neustart ist dann nicht nötig. Die Instanz hat in diesem Fall aber kein `ApplyChanges` mit vorhandenen Variablen gesehen: In `ApplyChanges` gemerkte IDs eigener Variablen sind weiter 0. Werden die Variablen angelegt, kommt je Variable `OM_CHILDADDED` an, sofern das Modul sich dafür registriert hat.

### Neue Instanz im laufenden Betrieb

Auf dem Slave laufen nacheinander:

1. `Create`
2. `ApplyChanges` mit den **Standardwerten** der Eigenschaften und Attribute (Status vorher 101)
3. `ApplyChanges` mit den Eigenschaften und Attributen des Masters
4. erst danach werden die Kindobjekte angelegt, nicht nur Statusvariablen, sondern auch Skripte, Medien, Ereignisse, Kategorien, Links und Unterinstanzen (Reihenfolge im Log gemessen)

In beiden `ApplyChanges` fehlen also alle eigenen Kindobjekte. Das betrifft jeden Zugriff darauf, nicht nur `GetValue`: `GetIDForIdent` und `IPS_GetObjectIDByIdent` liefern `false`, und jede Funktion, die diese ID als `int` erwartet, kann bei `strict_types=1` abbrechen (`IPS_GetMediaContent`, `IPS_SetEventActive`, `IPS_RunScript` usw.). Vor jedem Zugriff prüfen, ob das Objekt vorhanden ist.

Für Variablen gemessen: `SetValue` liefert `false` mit der Warnung „Object with ident … could not be found“, und ein `RegisterMessage` auf die eigene Variable ist nicht möglich. Es folgt kein weiteres `ApplyChanges`.

**Kindobjekte im StandBy nicht selbst anlegen:** Das Muster „fehlt das Objekt, dann `IPS_CreateMedia` / `IPS_CreateEvent` / `IPS_CreateScript` mit Ident“ wirkt auf dem Slave wirklich, anders als `RegisterVariable…`. Dasselbe gilt für `RegisterScript` (gemessen in `Create`). Kommt danach das Objekt des Masters mit demselben Ident, scheitert der Abgleich: „Fehlschlag 1/3: Ident must be unique for each category“. Der nächste Abgleich entfernt das eigene Objekt und läuft weiter. Bei 5 gleichzeitig angelegten Instanzen waren es aber 3 Fehlschläge in Folge, mit `FailoverCount` 3 und `FailoverActive` reicht das zum Hochstufen (gemessen mit einem Medienobjekt; mit `RegisterScript` waren es 2 Fehlschläge). Deshalb in `ApplyChanges` und `Create` auf StandBy prüfen, bevor ein Objekt angelegt wird.

Zwei Folgen für den Modulcode (Beispiel: SqueezeBox 4.32, Player und Splitter; per Unit-Test geprüft, nicht auf einem Slave):

- **Eigene Variable in `ApplyChanges` lesen:** `$this->GetValue()` liefert bei fehlender Variable `false` mit Warnung (auf dem Slave gemessen). Geht der Wert bei `strict_types=1` an einen `int`-Parameter, bricht `ApplyChanges` mit einem `TypeError` ab, und alles danach (Timer, `SetStatus`) entfällt. Auch der Abgleich scheitert dann an dieser Stelle: Der Slave entfernt die Instanz wieder und versucht es alle 5 Sekunden neu („Fehlschlag n/3“ im Log). Solange kommen auch alle anderen Änderungen nicht an (gemessen mit VoiceRSS 2.30). Eine Warnung allein bricht den Abgleich nicht ab. Vorher `FindIDForIdent(…) > 0` prüfen und sonst einen Standardwert nehmen.
- **`VM_UPDATE` eigener Variablen:** IDs und `RegisterMessage` in eine eigene Methode legen und sie in `ApplyChanges` **und** beim Verbinden aufrufen (`IOChangeState` mit `IS_ACTIVE`). Bei ID 0 nicht registrieren.

Beim **Neustart** des Slaves ist es einfacher: ein `Create` und ein `ApplyChanges` im Runlevel `KR_INIT`, mit den Werten des Masters und mit vorhandenen Variablen. Danach kommt `IPS_KERNELSTARTED` wie gewohnt.

### Geänderte Eigenschaften

Kommt durch die Änderung eine Variable hinzu, legt der Slave sie vor dem `ApplyChanges` an. Löscht der Master eine Variable, verschwindet sie auch auf dem Slave.

## Was im StandBy läuft und was nicht

| Aufruf auf dem Slave im StandBy | Ergebnis |
| --- | --- |
| `RegisterVariable…`, `MaintainVariable` (anlegen) | wird übersprungen, nur eine DEBUG-Meldung im Log: „Überspringe RegisterVariable für '…' aufgrund einer aktivierten Replikation!“ |
| `EnableAction` auf eine fehlende Variable | liefert `false` mit der Warnung „Object with ident … could not be found“, kein Abbruch |
| `UnregisterVariable` | **löscht wirklich**, der nächste Abgleich legt die Variable neu an |
| `SetValue`, `WriteAttribute…`, Name ändern | wirkt, bis der Abgleich den Wert des Masters zurückschreibt |
| `SetStatus` | wirkt und bleibt, auch ein falsches 102 |
| `SetTimerInterval` | wirkt und bleibt |
| Timer der Instanz | Auslöser zählt weiter (`LastRun`, `NextRun`), der Code wird nicht ausgeführt |
| `RegisterOnceTimer` | liefert `true`, wird nicht ausgeführt und auch nach dem Hochstufen **nicht nachgeholt** |
| Ereignisse (ausgelöst und zyklisch), Skript-Timer | werden nicht ausgeführt |
| `MessageSink` | **läuft**, auch `VM_UPDATE` bei jedem abgeglichenen Wert |
| `RequestAction`, öffentliche Funktionen | **laufen** und würden ans Gerät senden |
| `IPS_RunScript`, `IPS_RunScriptText` | **laufen** |
| Eingebaute IO (Client Socket, Server Socket) | Status 106, keine Verbindung |
| Eigene PHP-IO ohne Prüfung | Status 102, sie würde sich verbinden |
| Wiederholung von `ApplyChanges` bei einer IO im Fehlerstatus | auf dem Master etwa jede Minute, auf dem Slave nicht |

Ein Modul, das in `MessageSink` auf `VM_UPDATE` schaltet oder sendet, tut das im StandBy also ein zweites Mal. Dort auf StandBy prüfen.

## Hochstufen

`IPS_PromoteToReplicationMaster()` auf dem Slave, im Test nach rund 0,15 s fertig.

- Der Abgleich hält an.
- Alle Instanzen im Status 106 bekommen ein `ApplyChanges`, eigene wie eingebaute. Der Typ ist egal, auch ein Gerät auf 106 ist dabei. Im Log steht je Instanz „Aktivierung von […] erfolgreich“.
- Instanzen auf 102, 104 und 201 bekommen **kein** `ApplyChanges`. Es gibt auch keine Kernel-Nachricht (geprüft: `IPS_KERNELSTARTED`, `IPS_KERNELMESSAGE`). Ein Gerät unter einer IO merkt den Wechsel nur an deren `IM_CHANGESTATUS` (106 → 102).
- Attribute haben den letzten Stand des Masters, Buffer den eigenen Stand des Slaves. Sitzungen und Zwischenspeicher neu aufbauen.
- Timer, Ereignisse und Skript-Timer laufen ab sofort mit dem auf dem Slave gesetzten Intervall. Ausgefallene Läufe werden nicht nachgeholt.
- `RegisterVariable…` und `MaintainVariable` legen weiterhin nichts an. Ändert der Nutzer im hochgestuften Zustand eine Eigenschaft, die eine neue Variable bräuchte, oder legt er eine Instanz an, fehlen deren Variablen.

## Herunterstufen

`IPS_DemoteToReplicationSlave()` auf dem Slave.

- Symcon merkt sich, welche Instanzen es beim Hochstufen aktiviert hat, und ruft genau für diese `ApplyChanges` auf, **unabhängig vom jetzigen Status**. Eine inzwischen auf 104 oder 201 stehende Instanz war ebenfalls dabei.
- Eingebaute IOs gehen auf 106. Ein eigenes Modul geht nur dann auf 106, wenn es das selbst setzt.
- Instanzen, die beim Hochstufen nicht auf 106 standen, bekommen kein `ApplyChanges`. Eine PHP-IO ohne Prüfung bleibt also auf 102 und damit neben dem Master aktiv.
- Der nächste Abgleich verwirft alles, was im hochgestuften Zustand geändert wurde: Werte, Attribute, Eigenschaften (mit `ApplyChanges`), Namen und neu angelegte Objekte.

## Automatisches Failover

Eingestellt in der Kern-Instanz „Replication“ des Slaves mit `FailoverActive` und `FailoverCount` (im Test 3). Gemessen mit gesperrter Route zum Master:

- **`FailoverActive` aus:** Der Slave zählt nur Fehlschläge (beobachtet bis 7/3) und bleibt im StandBy. Übernehmen muss er von Hand per `IPS_PromoteToReplicationMaster()`. Ist der Master wieder erreichbar, läuft der Abgleich von selbst weiter.
- **`FailoverActive` ein:** Nach `FailoverCount` Fehlschlägen (3, rund 15 s) stuft er sich selbst hoch, im Log „Initiiere Failover nach Sync 3 Ausfällen!“.
- **`FailoverCount` 0:** Mit `FailoverActive` aus zählt das Log „Fehlschlag 1/0“, „2/0“, „3/0“ usw. weiter, der Slave stuft sich nie hoch. Mit `FailoverActive` ein stuft er sich dagegen schon wenige Sekunden nach dem Start hoch („Initiiere Failover nach Sync 0 Ausfällen!“), obwohl der Master läuft. Also nie 0 zusammen mit „ein“ verwenden.
- **Von allein zurück geht er nicht**, auch wenn der Master wieder erreichbar ist (beobachtet rund eine Minute). Erst `IPS_DemoteToReplicationSlave()` startet den Abgleich wieder.
- **Auch ein Modulfehler löst das Failover aus**, obwohl der Master läuft: ein fehlendes Modul auf dem Slave oder eine Ausnahme im `ApplyChanges` einer neuen Instanz (gemessen mit VoiceRSS 2.30). Beide Systeme sind dann gleichzeitig aktiv.

## Fehlendes oder anderes Modul auf dem Slave

- **Modul fehlt, Instanz wird im Betrieb angelegt:** Der Abgleich bricht an dieser Stelle ab, im Log „Fehlschlag 1/3: Cannot find module with GUID …“ (die zweite Zahl ist `FailoverCount`). Ab da kommen auch alle anderen Änderungen nicht mehr an, bis das Modul auf dem Slave geladen ist. Danach holt der Abgleich alles nach.
- **Mit automatischem Failover (`FailoverActive`) stuft sich der Slave dann selbst hoch**, obwohl der Master läuft, siehe „Automatisches Failover“.
- **Modul fehlt beim Start des Slaves:** Der Abgleich läuft, die Instanz steht auf 105 („Modul mit der GUID … nicht gefunden“).
- **Master hat eine neuere Version mit neuer Eigenschaft oder neuem Attribut:** kein Fehler. Bei der neuen Eigenschaft läuft auf dem Slave einmal `ApplyChanges`.
- **Slave hat eine neuere Version mit neuer Eigenschaft:** Der Abgleich entfernt sie aus der Konfiguration, `IPS_GetProperty` meldet „Eigenschaft … nicht gefunden“. Der Abgleich läuft weiter. Bei einem Update deshalb beide Systeme kurz nacheinander aktualisieren.

## Modus Parallel

Slave und Master arbeiten beide: Status 102, eingebaute IOs verbinden sich, Timer, Ereignisse und Skript-Timer laufen auf beiden. Der Abgleich überschreibt weiter die Werte des Slaves, `RegisterVariable…` wird auch hier übersprungen. Hoch- und Herunterstufen geht nicht („Die Replikation muss im Standby-Modus erfolgen!“).

## Selbst testen

- Nur mit zwei leeren Systemen. Beim Hochstufen neben einem laufenden Master sind beide aktiv; im Echtbetrieb vorher den Master stoppen.
- Modus und automatisches Failover stehen in der Kern-Instanz „Replication“ des Slaves. Änderungen wirken erst nach einem Neustart des Dienstes.
- Das Modul vor dem Test auf beiden Systemen in gleicher Version laden.
- Protokollieren in eine Datei im Log-Ordner (`IPS_GetLogDir()`): Variablen und Attribute eignen sich nicht, weil der Abgleich sie überschreibt.
- Prüfliste: Status 106 im StandBy, keine Verbindung, `RequestAction` sendet nicht, nach dem Hochstufen 102 und verbunden, nach dem Herunterstufen 106 und getrennt.

## Nicht geprüft

- Start des Slaves ohne erreichbaren Master (laut Dokumentation startet er nach mehreren Versuchen selbst als Master)
- WebHooks, WebOAuth und Kachel-Visualisierung auf dem Slave
- unterschiedliche Symcon-Versionen auf Master und Slave
