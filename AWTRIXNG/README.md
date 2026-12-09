# AWTRIX NG

Integriert eine Smart Pixel Clock mit [AWTRIX NG Firmware](https://blueforcer.github.io/awtrix-ng/), z. B. eine Ulanzi TC001, TC002 oder ein ESP32-Eigenbau, per HTTP API (`/api/v1`) in [Symcon](https://www.symcon.de/de/).

Für dieses Modul besteht kein Anspruch auf Fehlerfreiheit, Weiterentwicklung, sonstige Unterstützung oder Support.
Bevor das Modul installiert wird, sollte unbedingt ein Backup von Symcon durchgeführt werden.
Der Entwickler haftet nicht für eventuell auftretende Datenverluste oder sonstige Schäden.

### Inhaltsverzeichnis

1. [Funktionsumfang](#1-funktionsumfang)
2. [Voraussetzungen](#2-voraussetzungen)
3. [Software-Installation](#3-software-installation)
4. [Einrichten der Instanzen in Symcon](#4-einrichten-der-instanzen-in-symcon)
5. [Statusvariablen](#5-statusvariablen)
6. [Visualisierung](#6-visualisierung)
7. [PHP-Befehlsreferenz](#7-php-befehlsreferenz)

### 1. Funktionsumfang

* Anzeige ein/aus, Helligkeit, automatische Helligkeit
* Status: Firmware sowie – sofern vorhanden – Batterie, Temperatur, Luftfeuchtigkeit, Umgebungslicht und WLAN-Signal
* Einstellungen (Anzeigedauer, Übergangseffekt, Uhrstil, Textfarbe, …) optional aus Symcon verwalten
* Integrierte Apps (Time, Date, Temperature, Humidity, Battery) ein-/ausschalten, ohne Neustart
* Pushed Apps direkt im Formular: String-Variable als Lauftext, andere Variablen als Wert mit Einheit
* Benachrichtigungen per Auslöser-Variable, direkt im Formular, optional mit Vorab-Hinweis (z. B. rot blinkendes ALARM)
* Indikatoren, Mood-Light, Wetter-Overlays, Töne
* Täglicher Neustart und nächtliche Abschaltung der Anzeige

### 2. Voraussetzungen

- Symcon ab Version 9.0
- Uhr mit AWTRIX NG Firmware im selben Netzwerk

### 3. Software-Installation

* Über das Module Control folgende URL hinzufügen: `https://github.com/ubittner/SymconAWTRIXNG`

### 4. Einrichten der Instanzen in Symcon

Unter „Instanz hinzufügen“ kann das Modul „AWTRIX NG“ über den Schnellfilter gefunden werden.

__Konfigurationsseite__:

Die Konfigurationsseite ist in aufklappbare Bereiche gegliedert. Alle Änderungen werden erst mit „Änderungen übernehmen“ wirksam.

| Bereich                                                 | Beschreibung                                          |
|---------------------------------------------------------|-------------------------------------------------------|
| [Info](#info)                                           | Notiz zur Instanz                                     |
| [Gerät](#gerät)                                         | Verbindung, Anmeldung, Statusaktualisierung, Neustart |
| [Einstellungen](#einstellungen)                         | Globale Einstellungen der Uhr                         |
| [Integrierte Apps](#integrierte-apps)                   | Mitgelieferte Apps ein-/ausschalten                   |
| [Pushed Apps](#pushed-apps)                             | Eigene Apps in der App-Rotation                       |
| [Benachrichtigungen](#benachrichtigungen)               | Einmalige Meldungen über der App-Rotation             |
| [Automatische Deaktivierung](#automatische-deaktivierung) | Anzeige nachts aus- und morgens wieder einschalten  |
| [Aktionsbereich](#aktionsbereich)                       | Schaltflächen und Liste der Apps auf der Uhr          |

#### Info

| Feld  | Beschreibung                                       |
|-------|----------------------------------------------------|
| Notiz | Freitext, z. B. Standort der Uhr. Hat keine Funktion |

#### Gerät

| Feld                     | Standard | Beschreibung |
|--------------------------|----------|--------------|
| IP-Adresse oder Hostname | leer     | Adresse der Uhr, z. B. `192.168.1.50` oder `awtrix.local`. Leer: die Instanz ist inaktiv |
| Port                     | 80       | HTTP-Port der Uhr |
| Verbindungs-Timeout      | 5000 ms  | Maximale Wartezeit auf eine Antwort, mindestens 500 ms |
| Benutzername / Kennwort  | leer     | Nur ausfüllen, wenn am Gerät unter *System › Web server* die Anmeldung aktiviert ist (bei AWTRIX NG standardmäßig aus) |
| Statusaktualisierung     | 60 s     | Intervall, in dem Status und Sensorwerte gelesen werden. 0 = aus. Wird auch benötigt, um einen Neustart der Uhr zu erkennen und die Konfiguration erneut zu senden (siehe [Pushed Apps](#pushed-apps)) |
| Täglicher Neustart       | aus      | Startet die Uhr täglich zur angegebenen Uhrzeit neu (Standard 03:00 Uhr) |

Ist die Uhr nicht erreichbar, zeigt die Instanz den Status „AWTRIX NG ist nicht erreichbar“ (201), bei falschen Anmeldedaten „Authentifizierung fehlgeschlagen“ (202).

#### Einstellungen

Die Einstellungen werden nur gesendet, wenn **Einstellungen durch Symcon verwalten** aktiv ist. Dann überschreiben sie beim Übernehmen und nach jedem Neustart der Uhr die Werte am Gerät. Ist die Option aus, bleiben die Einstellungen der Uhr unverändert.

| Feld                                  | Standard | Beschreibung |
|---------------------------------------|----------|--------------|
| Anzeigedauer pro App                  | 7 s      | Wie lange jede App angezeigt wird, bevor zur nächsten gewechselt wird |
| Automatisch zur nächsten App wechseln | an       | Aus: die aktuelle App bleibt stehen |
| Übergangseffekt                       | Rain     | Effekt beim Wechsel zwischen Apps, z. B. Slide, Fade, Zoom, Random |
| Dauer des Übergangs                   | 1000 ms  | Dauer des Übergangseffekts |
| Stil der Uhr-App                      | 1        | 0–6: Darstellung der integrierten Uhrzeit-App (Kalenderbox, große Uhr, Binäruhr, …) |
| Standard-Textfarbe                    | Weiß     | Textfarbe der integrierten Apps (Uhrzeit, Datum, …). Pushed Apps und Benachrichtigungen haben eine eigene Textfarbe |
| Texte in Großbuchstaben               | an       | Zeigt alle Texte in Großbuchstaben |

#### Integrierte Apps

Die integrierten Apps werden nur geschaltet, wenn **Integrierte Apps durch Symcon verwalten** aktiv ist. Ein Neustart der Uhr ist dafür nicht nötig.

| Feld             | Beschreibung |
|------------------|--------------|
| Uhrzeit          | App `Time` |
| Datum            | App `Date` |
| Temperatur       | App `Temperature`, nur mit Sensor |
| Luftfeuchtigkeit | App `Humidity`, nur mit Sensor |
| Batterie         | App `Battery`, nur mit Batterie |

#### Pushed Apps

Pushed Apps werden vollständig im Formular ausgefüllt, ein Skript ist nicht nötig.
Jede App zeigt den Inhalt einer Variable an:

* **String-Variable**: der Inhalt wird als Lauftext angezeigt. Für einen festen Lauftext den Text in eine String-Variable schreiben und diese auswählen.
* **Andere Variable** (Integer, Float, Boolean): der Wert mit Einheit, z. B. `1.234 W`.

| Feld | Beschreibung |
|------|--------------|
| Aktiviert | Nur aktivierte Apps werden gesendet. Deaktivierte Apps werden beim Übernehmen von der Uhr gelöscht |
| App-Name | Name der App auf der Uhr: 1–32 Zeichen `A-Z a-z 0-9 _ -`. Nicht erlaubt sind `active`, `next`, `previous` und `order` |
| Bezeichnung | Frei wählbar, nur zur Übersicht in der Liste |
| Variable | Die Variable, deren Inhalt angezeigt wird |
| Text davor | Optional, z. B. `PV` ergibt `PV 1.234 W` |
| Einheit | Nur für Zahlenwerte. Leer: Wert samt Einheit aus der Darstellung der Variable (z. B. `1.234 W`). Gefüllt: Rohwert mit dieser Einheit |
| Nachkommastellen | Nur zusammen mit einer eigenen Einheit |
| Icon | Name des Icons auf der Uhr, z. B. `sun` (siehe [Icons](#icons)). Leer = kein Icon |
| Textfarbe | Farbe des Texts, muss immer ausgewählt werden. Standard: Weiß |
| Texteffekt | *Kein*, *Blinken* (Text abwechselnd schwarz und farbig) oder *Pulsieren* (Text weich aus- und eingeblendet). Wirkt nur auf den Text, nicht auf das Icon |
| Effektdauer | Dauer eines ganzen Zyklus in ms, Standard 1000 |
| Wiederholungen des Lauftexts | So oft läuft der Text über das Display, 0 = aus. Wirkt nur bei Text, der länger als das Display ist |
| Anzeigedauer | Sekunden, 0 = globale Anzeigedauer |
| Scrollgeschwindigkeit | Prozent, 100 = normal, 0 = Standard |
| Lebensdauer | Minuten, 0 = unbegrenzt. Wird die App in dieser Zeit nicht neu gesendet, greift *Nach Ablauf der Lebensdauer* |
| Nach Ablauf der Lebensdauer | *App entfernen* oder *App rot markieren* (Hinweis auf veraltete Daten) |
| Bei Änderung senden | Neu senden, sobald sich der Wert der ausgewählten Variable ändert |
| Zyklisch senden | Im Intervall *Zyklische Aktualisierung* neu senden |
| Nur anzeigen, wenn Bedingung erfüllt | Optional. Ist die Bedingung nicht erfüllt, wird die App von der Uhr entfernt und erscheint wieder, sobald sie erfüllt ist |
| Zusätzliche Felder | Optional, JSON-Objekt mit weiteren [Payload-Schlüsseln](https://blueforcer.github.io/awtrix-ng/esp32/reference/payload/), z. B. `{"effect":"Plasma"}`. Überschreibt gleichnamige Werte |

Unter der Liste:

| Feld | Standard | Beschreibung |
|------|----------|--------------|
| Zyklische Aktualisierung | 60 s | Intervall für alle Apps mit *Zyklisch senden*. 0 = aus |

Beispiel: Die PV-Leistung (Variable 35184) mit Icon und 10 Sekunden Anzeigedauer:
App-Name `Solar`, Variable 35184, Icon `sun`, Anzeigedauer `10`, *Bei Änderung senden*.
Gesendet wird `{"text":"1234 W","icon":"sun","durationMs":10000}`.

Beispiel Lauftext: Den Text `Bitte Mülltonne rausstellen` in eine String-Variable schreiben, dann App-Name `Muell`, Variable = diese String-Variable, Wiederholungen `3`, *Bei Änderung senden*.
Ändert sich der Inhalt der Variable, wird der neue Text gesendet. Ist die Variable leer, wird die App von der Uhr entfernt und erscheint wieder, sobald die Variable einen Text enthält.

Pushed Apps liegen bei AWTRIX NG nur im Arbeitsspeicher. Das Modul erkennt einen Neustart der Uhr bei der Statusaktualisierung (Laufzeit wird kleiner) und sendet Einstellungen und Pushed Apps dann erneut. Ist die Uhr beim Übernehmen nicht erreichbar, wird die Konfiguration gesendet, sobald sie wieder antwortet. Dafür muss die Statusaktualisierung aktiv sein (Intervall > 0).
Pushed Apps, die aus der Liste entfernt oder deaktiviert werden, löscht das Modul beim Übernehmen von der Uhr.

#### Icons

Ein Icon wird über seinen **Namen** angegeben. Der Name ist der Dateiname ohne Endung im Ordner `/ICONS` der Uhr: `sun.gif` wird mit `sun` angezeigt. Groß-/Kleinschreibung wird unterschieden.

Eine neue Uhr hat keine Icons. Sie werden in der Weboberfläche der Uhr unter *Icons* hinzugefügt: aus dem AWTRIX Hub, als eigene Datei (GIF oder JPEG, 8×8) oder im Icon-Editor. Siehe [Icons](https://blueforcer.github.io/awtrix-ng/esp32/guides/icons/) in der AWTRIX NG Dokumentation.

Gibt es zu einem Namen keine Datei, zeigt die Uhr kein Icon und den Text über die volle Breite.

#### Benachrichtigungen

Eine Benachrichtigung wird einmalig über der App-Rotation angezeigt, sobald die *auslösende Variable* die Bedingung und die *weiteren Bedingungen* erfüllt.
*Mehrfachauslösung* löst auch aus, wenn die Variable nur aktualisiert wurde, ohne dass sich der Wert geändert hat.

| Feld | Beschreibung |
|------|--------------|
| Aktiviert | Nur aktivierte Benachrichtigungen werden ausgelöst |
| Bezeichnung | Frei wählbar, nur zur Übersicht in der Liste |
| Auslösende Variable / Bedingung | Variable, deren Änderung die Benachrichtigung auslöst, mit der Bedingung, z. B. Haustür = offen |
| Mehrfachauslösung | Auslösen auch bei Aktualisierung ohne Wertänderung |
| Weitere Bedingungen | Optional, müssen zusätzlich erfüllt sein, z. B. Anwesenheit = abwesend |

Der Inhalt wird wie bei den Pushed Apps ausgefüllt (Variable, Text davor, Einheit, Nachkommastellen, Icon, Textfarbe, Texteffekt, Effektdauer, Wiederholungen, Anzeigedauer, Scrollgeschwindigkeit, Zusätzliche Felder): eine String-Variable als Lauftext, andere Variablen als Wert mit Einheit. Ist keine Variable ausgewählt, wird der Wert der auslösenden Variable angezeigt. Ist der Text leer, wird keine Benachrichtigung gesendet. Zusätzlich gibt es:

| Feld | Beschreibung |
|------|--------------|
| Halten bis zur Quittierung | Bleibt stehen, bis sie quittiert wird: an der Uhr die **mittlere Taste einmal kurz** drücken oder per `AWTNG_DismissNotification`. Ein Lauftext läuft bis dahin endlos weiter, *Wiederholungen des Lauftexts* hat dann keine Wirkung. Weitere Benachrichtigungen warten so lange |
| Anzeige einschalten, falls aus | Schaltet die ausgeschaltete Anzeige für die Meldung ein |
| Ton | Name einer gespeicherten Melodie bzw. MP3 oder ein RTTTL-Text, z. B. `bell:d=4,o=5,b=120:c,e,g` |

##### Vorab-Hinweis

Mit *Vorab-Hinweis* erscheint vor der eigentlichen Benachrichtigung ein kurzer, fester Hinweis, z. B. ein rot blinkendes `ALARM`. Die Uhr zeigt beide nacheinander an.

| Feld | Standard | Beschreibung |
|------|----------|--------------|
| Vorab-Hinweis | aus | Vorab-Hinweis senden |
| Vorab-Hinweis: Text | `ALARM` | Fester Text. Kurzer Text steht still und mittig |
| Vorab-Hinweis: Textfarbe | Rot | |
| Vorab-Hinweis: Texteffekt | Blinken | *Kein*, *Blinken* oder *Pulsieren* |
| Vorab-Hinweis: Effektdauer | 500 ms | Dauer eines ganzen Blink- bzw. Pulszyklus |
| Vorab-Hinweis: Anzeigedauer | 5 s | So lange steht der Vorab-Hinweis, danach folgt die Benachrichtigung |

Icon und *Anzeige einschalten, falls aus* gelten auch für den Vorab-Hinweis. Der *Ton* wird mit dem Vorab-Hinweis abgespielt, nicht noch einmal mit der Benachrichtigung. Ist der Text der Benachrichtigung leer, wird auch kein Vorab-Hinweis gesendet.

Beispiel Alarm: Vorab-Hinweis `ALARM` rot blinkend für 5 Sekunden, danach der Lauftext aus einer String-Variable in Weiß mit 3 Wiederholungen:
Textfarbe Weiß, Wiederholungen `3`, *Vorab-Hinweis* an (Standardwerte). Gesendet werden nacheinander:

```
{"text":"ALARM","textColor":"#FF0000","durationMs":5000,"textBlinkMs":500}
{"text":"Einbruch Erdgeschoss","textColor":"#FFFFFF","repeat":3}
```

Mit *Halten bis zur Quittierung* läuft der Lauftext statt 3-mal endlos weiter, bis er an der Uhr mit der mittleren Taste quittiert wird.

AWTRIX NG prüft die gesendeten Daten streng. Bei einem Fehler (z. B. unbekannter Schlüssel in *Zusätzliche Felder*) schreibt das Modul die Meldung der Uhr mit dem betroffenen Feld in die Meldungen.

Für Sonderfälle kann weiterhin eine eigene Automation bzw. ein Skript `AWTNG_PushApp` oder `AWTNG_SendNotification` aufrufen (siehe [PHP-Befehlsreferenz](#7-php-befehlsreferenz)).

#### Automatische Deaktivierung

| Feld                       | Standard  | Beschreibung |
|----------------------------|-----------|--------------|
| Anzeige nachts ausschalten | aus       | Schaltet die Anzeige zu den angegebenen Uhrzeiten aus und wieder ein |
| Ausschalten um             | 22:00 Uhr | Anzeige aus |
| Einschalten um             | 06:00 Uhr | Anzeige ein |

Benachrichtigungen mit *Anzeige einschalten, falls aus* werden auch nachts angezeigt.

#### Aktionsbereich

| Schaltfläche          | Beschreibung |
|-----------------------|--------------|
| Status aktualisieren  | Liest Status und Sensorwerte sofort von der Uhr |
| Apps auslesen         | Füllt die Liste *Apps auf dem Gerät* mit Position, Name, Herkunft (wie von der Uhr gemeldet), Aktiviert und In Rotation |
| Testbenachrichtigung  | Zeigt 5 Sekunden lang `Symcon` in Grün auf der Uhr |
| Vorherige / Nächste App | Wechselt die angezeigte App |
| Neustart              | Startet die Uhr neu. Einstellungen und Pushed Apps werden bei der nächsten Statusaktualisierung erneut gesendet |

### 5. Statusvariablen

Die Statusvariablen werden automatisch angelegt. Variablen für Sensoren werden erst angelegt, wenn die Uhr den jeweiligen Wert liefert.

| Ident          | Name                    | Typ     | Icon                  | Beschreibung                                    |
|----------------|-------------------------|---------|-----------------------|-------------------------------------------------|
| Power          | Anzeige                 | Boolean | `power-off`           | Anzeige ein/aus (schaltbar)                     |
| Brightness     | Helligkeit              | Integer | `brightness`          | 0–255 (schaltbar, schaltet Auto-Helligkeit aus) |
| AutoBrightness | Automatische Helligkeit | Boolean | `wand-magic-sparkles` | Helligkeit über Lichtsensor (schaltbar)         |
| Battery        | Batterie                | Integer | `battery-half`        | Ladezustand in %                                |
| Temperature    | Temperatur              | Float   | `temperature-half`    | °C                                              |
| Humidity       | Luftfeuchtigkeit        | Float   | `droplet`             | %                                               |
| LightLevel     | Umgebungslicht          | Float   | `sun`                 | relativ in %, kein Lux-Wert                     |
| WifiSignal     | WLAN-Signal             | Integer | `wifi`                | dBm                                             |
| Firmware       | Firmware                | String  | `microchip`           | Firmware-Version                                |

Es werden Darstellungen (Presentations) statt Variablenprofilen verwendet. Die Icons sind Font-Awesome-Namen und werden in der Darstellung gesetzt. Ein am Objekt eingestelltes Icon hat Vorrang.

### 6. Visualisierung

* Anzeige ein/aus
* Helligkeit und automatische Helligkeit
* Anzeige der Status- und Sensorwerte

### 7. PHP-Befehlsreferenz

Alle Funktionen geben bei Befehlen `true` bei Erfolg zurück. Lesende Funktionen liefern die JSON-Antwort der Uhr als String.

```php
// Gerät
AWTNG_UpdateStatus(int $InstanceID): void;
AWTNG_GetDevice(int $InstanceID): string;
AWTNG_GetCapabilities(int $InstanceID): string;      // Effekte, Übergänge, Overlays, Sensoren
AWTNG_GetScreen(int $InstanceID): string;            // aktuelles Bild Pixel für Pixel
AWTNG_RebootDevice(int $InstanceID): bool;

// Anzeige
AWTNG_SetPower(int $InstanceID, bool $State): bool;
AWTNG_SetBrightness(int $InstanceID, int $Brightness): bool;            // 0-255
AWTNG_SetAutoBrightness(int $InstanceID, bool $State): bool;
AWTNG_SetOverlay(int $InstanceID, string $Overlay): bool;               // drizzle, frost, rain, snow, storm, thunder, '' = aus
AWTNG_SetMoodlight(int $InstanceID, string $Payload): bool;             // '{"kelvin":2700,"brightness":90}'
AWTNG_DisableMoodlight(int $InstanceID): bool;

// Einstellungen
AWTNG_GetSettings(int $InstanceID): string;
AWTNG_PatchSettings(int $InstanceID, string $Payload): string;          // '{"volume":40}', liefert alle Einstellungen

// Apps
AWTNG_GetApps(int $InstanceID): string;
AWTNG_ShowApps(int $InstanceID): void;                                  // Liste auf der Konfigurationsseite
AWTNG_SwitchToApp(int $InstanceID, string $Name, bool $Fast): bool;
AWTNG_NextApp(int $InstanceID): bool;
AWTNG_PreviousApp(int $InstanceID): bool;
AWTNG_EnableApp(int $InstanceID, string $Name, bool $State): bool;
AWTNG_SetAppOrder(int $InstanceID, string $Payload): bool;              // '{"order":["Time","weather"],"disabled":["Battery"]}'
AWTNG_PushApp(int $InstanceID, string $Name, string $Payload): bool;
AWTNG_DeleteApp(int $InstanceID, string $Name): bool;
AWTNG_UpdatePushedApps(int $InstanceID): void;

// Benachrichtigungen
AWTNG_SendNotification(int $InstanceID, string $Payload): bool;
AWTNG_Notify(int $InstanceID, string $Text, string $Icon, string $Color): bool;
AWTNG_SendTestNotification(int $InstanceID): void;
AWTNG_DismissNotification(int $InstanceID): bool;
AWTNG_DismissNotificationByName(int $InstanceID, string $Name): bool;

// Indikatoren (1-3)
AWTNG_SetIndicator(int $InstanceID, int $Indicator, string $Color, int $BlinkMs, int $FadeMs): bool;
AWTNG_ClearIndicator(int $InstanceID, int $Indicator): bool;

// Audio (TC002 / ESP32-S3 mit Verstärker bzw. Buzzer)
AWTNG_PlaySound(int $InstanceID, string $Payload): bool;                // '"ding"' oder '{"rtttl":"..."}'
AWTNG_StopSound(int $InstanceID): bool;

// Automatische Deaktivierung
AWTNG_StartAutomaticDeactivation(int $InstanceID): void;
AWTNG_StopAutomaticDeactivation(int $InstanceID): void;

// Beliebiger API-Aufruf
AWTNG_SendCommand(int $InstanceID, string $Method, string $Path, string $Payload): string;
```

Beispiele:

```php
// Temperatur als Pushed App
AWTNG_PushApp(12345, 'aussen', json_encode([
    'text'      => GetValueFormatted(23456),
    'icon'      => 'thermometer',
    'textColor' => '#00AAFF'
]));

// Kurze Benachrichtigung
AWTNG_Notify(12345, 'Waschmaschine fertig', '', '#00FF00');

// Indikator 1 rot blinkend
AWTNG_SetIndicator(12345, 1, '#FF0000', 500, 0);
```
