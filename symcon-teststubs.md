# Unit-Tests mit den Symcon-Stubs

Die [SymconStubs](https://github.com/symcon/SymconStubs) bilden Kernel, Objektbaum, Instanzen, Variablen, Archiv, Debug und Log in PHP nach. Damit lassen sich Module als echte Instanzen testen, ohne Live-System und ohne Eingriff in den Objektbaum des Nutzers (z. B. Migrationen, Variablen anlegen/verschieben, Datenfluss). Eingebunden als Submodul unter `tests/stubs`.

## Aufbau eines Tests

```php
<?php

declare(strict_types=1);

include_once __DIR__ . '/stubs/autoload.php';

use PHPUnit\Framework\TestCase;

class MyModuleTest extends TestCase
{
    private const ModuleID = '{…}'; // GUID aus module.json

    public function setUp(): void
    {
        IPS\Kernel::reset();                                                   // leerer Kernel je Test
        IPS\ModuleLoader::loadLibrary(__DIR__ . '/../library.json');           // eigene Library
        IPS\ModuleLoader::loadLibrary(__DIR__ . '/stubs/CoreStubs/library.json'); // Archiv, WebFront, Kachel-Visu …
        IPS\ModuleLoader::loadLibrary(__DIR__ . '/stubs/IOStubs/library.json');   // nur bei Bedarf (ClientSocket, VirtualIO …)
        IPS\ActionPool::loadActions(__DIR__ . '/../actions');                  // nur, wenn die Library Aktionen hat
        parent::setUp();
        IPS_CreateVariableProfile('~Switch', VARIABLETYPE_BOOLEAN);           // genutzte Systemprofile selbst anlegen
    }

    public function testSomething(): void
    {
        $Iid = IPS_CreateInstance(self::ModuleID);                   // ruft Create() auf
        IPS_SetConfiguration($Iid, json_encode(['Property' => 1]));
        IPS_ApplyChanges($Iid);                                      // ruft ApplyChanges() auf
        $Intf = IPS\InstanceManager::getInstanceInterface($Iid);     // Objekt der Modulklasse
        // öffentliche Methoden direkt aufrufen, z.B. $Intf->ReceiveData(…), $Intf->Migrate(…), $Intf->Translate(…)
    }
}
```

## Was sich so prüfen lässt

- **Objektbaum:** `IPS_CreateVariable`, `IPS_SetParent`, `IPS_SetIdent`, `IPS_SetName`, `IPS_GetObjectIDByIdent`, `IPS_GetChildrenIDs`, `IPS_GetObject` arbeiten wie im Kernel. Damit Ausgangslagen nachbauen (z. B. Variablen alter Versionen) und das Ergebnis prüfen.
- **Migration:** `$Intf->Migrate($JSON)` mit den gespeicherten Daten einer alten Version aufrufen (`{"configuration": {…}, "attributes": {…}}`, fehlende Attribute = alte Instanz). Rückgabe `''` = keine Änderung. Attribute einer Instanz: `$Intf->GetPersistence()['attributes']`. Referenzumsetzung: FritzBox, `tests/LegacySubVariablesMigrateTest.php`.
- **Datenfluss:** Nachrichten direkt an `$Intf->ReceiveData(json_encode([...]))` geben. Eine echte MessageSink gibt es nicht; Zustände, die sonst eine Meldung setzt, im Test selbst setzen (z. B. Buffer). Referenzumsetzung: Zigbee2MQTT, `tests/DumpInclude.php` (Dump aus dem Debug einer echten Instanz als Testdaten).
- **Variablen und Darstellungen:** Werte mit `GetValue`, Darstellung mit `IPS_GetVariable(…)['VariablePresentation']` prüfen.
- **Zeitstempel und Timer:** `VariableUpdated`/`VariableChanged` setzen die Stubs beim Schreiben auf die aktuelle Zeit. Für Ausgangslagen in der Vergangenheit das private Feld `IPS\VariableManager::$variables` per `ReflectionProperty` lesen, ändern und zurückschreiben. Das Intervall eines Timers liefert die geschützte Methode `GetTimerInterval(<Ident>)` der Instanz per `ReflectionMethod` (`IPS_GetTimer` ist nicht umgesetzt). `MessageSink` direkt aufrufen, z. B. `$Intf->MessageSink(time(), $VarID, VM_UPDATE, [$Wert, $Geändert, $AlterWert])`. Referenzumsetzung: NoTrigger, `tests/FunctionTest.php`.
- **Debug und Log:** `IPS\DebugServer::getDebugMessages($Iid)` und `IPS\LogServer::getLogMessages(…)` liefern die gesendeten Meldungen (vorher Debug per `IPS_EnableDebug` aktivieren, falls nötig).

## Fallstricke

- Instanzen nur über `IPS_CreateInstance` erzeugen. Mit `ReflectionClass::newInstanceWithoutConstructor()` fehlt das interne Modul der Stub-Basisklasse: Jeder Aufruf, der bis `IPSModule`/`IPSModuleStrict` durchgeht (z. B. `parent::Migrate`), bricht mit „must not be accessed before initialization“ ab. Reine Hilfslogik ohne Kernel lieber in lib-Klassen auslagern und direkt testen.
- Geänderte Eigenschaften übernehmen die Stubs erst in `parent::ApplyChanges()`, Symcon dagegen schon vor dem Aufruf. Steht `parent::ApplyChanges()` im Modul am Ende, liest der Code davor im Test noch die alten Werte. Das ist kein Modulfehler: im Test `IPS_ApplyChanges` zweimal aufrufen (Kodi, 2026-12-15).
- `IPS\Kernel::reset()` in `setUp()`, sonst hängen Objekte vorheriger Tests im Baum.
- Systemprofile (`~Switch`, `~Shutter`, `~Volt` …) bringen aktuelle Stubs mit (`KernelStubs.php`); `IPS_CreateVariableProfile('~…')` bricht dort mit „Profilename cannot have special chars“ ab. Nur bei älteren Stubs die genutzten Profile in `setUp()` selbst anlegen.
- **Splitter mit Anfrage und Antwort testen:** Wartet der Splitter nach `SendDataToParent` in einer Schleife auf die Antwort, die sonst ein anderer Thread über `ReceiveData` ablegt, braucht der Test eine eigene IO-Instanz (kleine Test-Library unter `tests/`, per `loadLibrary` geladen), deren `ForwardData` die Antwort sofort per `SendDataToChildren` zurückgibt. Die Antwort liegt dann schon vor, wenn die Warteschleife beginnt. Die Geräte-Logik in eine eigene Simulator-Klasse legen und diese gegen die Herstellerdoku testen; dieselbe Klasse kann live hinter Server Socket und Register Variable laufen (Referenz: SIRO, `tests/BridgeSimulator.php`, `tests/TestBridge`). Unaufgeforderte Meldungen live per `SSCK_SendText(<Server Socket>, …)` einspielen.
- `RegisterOnceTimer` führt das Skript in den Stubs sofort und im selben Aufruf aus.
- Die Sprache für `Translate` ist die der Stubs; erwartete Texte daher über `$Intf->Translate(…)` bilden statt fest einzutragen.
- `IPS_CreateInstance` ruft in den Stubs nach `Create()` sofort auch `ApplyChanges()` auf, mit den Standardwerten der Eigenschaften. Lädt `ApplyChanges` Daten per HTTP, greift damit jeder Test auf das Netz zu. Abhilfe ohne Änderung am Modul: in `setUp()` die Stream-Wrapper `http`/`https` durch eine Testklasse ersetzen (`stream_wrapper_unregister`/`stream_wrapper_register`, in `tearDown()` `stream_wrapper_restore`), die Testdaten liefert (Beispiel: Schulferien, `tests/ModuleTest.php`, `FakeCalendarServer`).
- Statusvariablen einer Instanz lassen sich im Test nicht per `SetValue` überschreiben („Variable is marked as read-only“). Ob eine Auswertung gelaufen ist, über `IPS\DebugServer::getDebugMessages($Iid)` prüfen.
- Kein Zugriff auf Geräte oder Netzwerk: Antworten von Geräten über `ReceiveData` bzw. die IOStubs einspielen, Funktionen mit echtem Netzwerkzugriff nicht im Test aufrufen.
- Die Stubs werden aktualisiert (`git submodule update --remote tests/stubs`); bricht danach ein Test, erst prüfen, ob sich das Verhalten der Stubs geändert hat.
