[![SDK](https://img.shields.io/badge/Symcon-PHPModul-red.svg)](https://www.symcon.de/service/dokumentation/entwicklerbereich/sdk-tools/sdk-php/)
[![Module Version](https://img.shields.io/badge/dynamic/json?url=https%3A%2F%2Fraw.githubusercontent.com%2FNall-chan%2FGitHubStatus%2Frefs%2Fheads%2Fmaster%2Flibrary.json&query=%24.version&label=Modul%20Version&color=blue)]()
[![Symcon Version](https://img.shields.io/badge/dynamic/json?url=https%3A%2F%2Fraw.githubusercontent.com%2FNall-chan%2FGitHubStatus%2Frefs%2Fheads%2Fmaster%2Flibrary.json&query=%24.compatibility.version&suffix=%3E&label=Symcon%20Version&color=green)](https://www.symcon.de/de/service/dokumentation/installation/migrationen/v80-v81-q3-2025/)  
[![License](https://img.shields.io/badge/License-CC%20BY--NC--SA%204.0-green.svg)](https://creativecommons.org/licenses/by-nc-sa/4.0/)
[![Check Style](https://github.com/Nall-chan/GitHubStatus/workflows/Check%20Style/badge.svg)](https://github.com/Nall-chan/GitHubStatus/actions)
[![Run Tests](https://github.com/Nall-chan/GitHubStatus/workflows/Run%20Tests/badge.svg)](https://github.com/Nall-chan/GitHubStatus/actions)  
[![PayPal.Me](https://img.shields.io/badge/PayPal-Me-lightblue.svg)](#3-spenden)
[![Wunschliste](https://img.shields.io/badge/Wunschliste-Amazon-ff69fb.svg)](#3-spenden)  

# GitHub-Status <!-- omit in toc -->

Symcon-Modul, das den aktuellen Status der GitHub-Dienste anzeigt.  

## Inhaltsverzeichnis <!-- omit in toc -->

- [1. Funktionsumfang](#1-funktionsumfang)
- [2. Voraussetzungen](#2-voraussetzungen)
- [3. Software-Installation](#3-software-installation)
- [4. Einrichten der Instanzen in Symcon](#4-einrichten-der-instanzen-in-symcon)
- [5. Statusvariablen](#5-statusvariablen)
- [6. Visualisierung](#6-visualisierung)
  - [Kachel Visualisierung](#kachel-visualisierung)
  - [WebFront Visualisierung](#webfront-visualisierung)
- [7. PHP-Befehlsreferenz](#7-php-befehlsreferenz)
- [8. Aktionen](#8-aktionen)
- [9. Anhang](#9-anhang)
  - [1. GUID der Module](#1-guid-der-module)
  - [2. Changelog](#2-changelog)
  - [3. Spenden](#3-spenden)
- [10. Lizenz](#10-lizenz)

## 1. Funktionsumfang

- Liest den Status der GitHub-Dienste von der Statusseite [githubstatus.com](https://www.githubstatus.com).
- Zeigt die Gesamtbewertung und für jeden Dienst, den GitHub auf der Statusseite führt, eine eigene Statusvariable, z. B. Git Operations, Actions oder Pull Requests.
- Nennt die Anzahl der laufenden Störungen und die aktuelle Störung mit Stand und Link.
- Der Status wird im eingestellten Intervall abgerufen (Standard 5 Minuten), außerdem beim Übernehmen der Konfiguration und über `GH_Update`.

## 2. Voraussetzungen

- Symcon ab Version 8.1
- Internetzugriff des Symcon-Systems auf `www.githubstatus.com`

## 3. Software-Installation

Über den Module Store in Symcon das Modul `GitHub Status` hinzufügen.  

![Module Store](imgs/install.png)

## 4. Einrichten der Instanzen in Symcon

Unter `Instanz hinzufügen` ist das Modul `GitHub-Status` unter dem Hersteller `GitHub` bzw. über den Schnellfilter `GitHub` zu finden.  

![Instanz hinzufügen](imgs/create.png)

![Konfiguration](imgs/config.png)

**Konfigurationsseite:**

| Eigenschaft    | Name     | Typ     | Standardwert | Beschreibung                                  |
| :------------- | :------- | :------ | :----------- | :-------------------------------------------- |
| Abrufintervall | Interval | integer | 5            | Abstand der Abrufe in Minuten, mindestens `1` |

**Eigenschaften per Skript setzen:**

```php
IPS_SetProperty(12345, 'Interval', 10); // alle 10 Minuten
IPS_ApplyChanges(12345);
```

Die Schaltfläche `Update` ruft den Status sofort ab.  

## 5. Statusvariablen

![Objektbaum](imgs/vars.png)

| Ident             | Name               | Typ     | Beschreibung |
| :---------------- | :----------------- | :------ | :----------- |
| Status            | Beeinträchtigungen | integer | Gesamtbewertung der Statusseite (Werte siehe unten) |
| TimeStamp         | Aktualisierung     | integer | Zeitpunkt, zu dem GitHub die Statusseite zuletzt geändert hat |
| LastMessage       | Beschreibung       | string  | Zusammenfassung von GitHub in englischer Sprache, z. B. „All Systems Operational“ |
| ID der Komponente | Name des Dienstes  | integer | Zustand eines Dienstes, z. B. „Git Operations“ oder „Actions“ (Werte siehe unten) |
| IncidentCount     | Störungen          | integer | Anzahl der laufenden Störungen |
| Incident          | Aktuelle Störung   | string  | Titel, Stand und Link der ersten von GitHub gemeldeten Störung, je eine Zeile. Leer, wenn es keine Störung gibt. |
| LastQuery         | Letzter Abruf      | integer | Zeitpunkt des letzten Abrufs, auch wenn er fehlgeschlagen ist |

**Werte der Variable „Beeinträchtigungen“:**

| Wert | Anzeige                      |
| :--- | :--------------------------- |
| 0    | Statusseite nicht erreichbar |
| 1    | Keine                        |
| 2    | Gering                       |
| 3    | Stark                        |
| 4    | Kritisch                     |
| 5    | Wartung                      |

**Werte der Variablen der Dienste:**

| Wert | Anzeige                      |
| :--- | :--------------------------- |
| 0    | Statusseite nicht erreichbar |
| 1    | Betriebsbereit               |
| 2    | Leistung verschlechtert      |
| 3    | Teilausfall                  |
| 4    | Totalausfall                 |
| 5    | Wartung                      |

Die Variablen der Dienste werden beim Abruf automatisch angelegt. Ihr Ident ist die ID, unter der GitHub den Dienst auf der Statusseite führt, ihr Name der englische Name des Dienstes.  

Der Stand einer Störung wird übersetzt: „Wird untersucht“, „Ursache gefunden“, „Wird beobachtet“.  

Ist die Statusseite nicht erreichbar, stehen „Beeinträchtigungen“ und alle Dienste auf `0`. „Aktualisierung“, „Störungen“ und „Aktuelle Störung“ behalten den zuletzt gelesenen Stand.  

> [!NOTE]
> Entfernt GitHub einen Dienst von der Statusseite, bleibt dessen Variable bestehen und wird nicht mehr aktualisiert. Sie kann von Hand gelöscht werden.

## 6. Visualisierung

### Kachel Visualisierung

![Kachel Visualisierung](imgs/tile_list.png)

Das Bild zeigt die maximierte Instanz mit allen Statusvariablen. Die Variablen sind reine Anzeigen und lassen sich nicht bedienen. „Aktuelle Störung“ ist mehrzeilig und erscheint in der Liste als Symbol zum Öffnen.

### WebFront Visualisierung

![WebFront Visualisierung](imgs/webfront.png)

„Aktuelle Störung“ erscheint als Textfeld und ist leer, solange GitHub keine Störung meldet.

## 7. PHP-Befehlsreferenz

```php
bool GH_Update(integer $InstanzID);
```

Ruft den Status sofort ab und aktualisiert die Statusvariablen.

- `$InstanzID`: ID der GitHub-Status-Instanz.
- Rückgabe: `true`, wenn die Statusseite gelesen und ausgewertet wurde. Bei `false` war sie nicht erreichbar oder hat ungültig geantwortet, die Ursache wird als Fehlermeldung ausgegeben.
- Ob es Beeinträchtigungen gibt, steht nicht im Rückgabewert, sondern in der Statusvariable „Beeinträchtigungen“.

**Beispiel:**

```php
if (GH_Update(12345)) {
    if (GetValue(IPS_GetObjectIDByIdent('Status', 12345)) > 1) {
        echo 'GitHub meldet Beeinträchtigungen.';
    }
}
```

## 8. Aktionen

**Grundsätzlich können alle bedienbaren Statusvariablen als Ziel einer [`Aktion`](https://www.symcon.de/service/dokumentation/konzepte/automationen/ablaufplaene/aktionen/) mit `Auf Wert schalten` angesteuert werden, so dass hier keine speziellen Aktionen benutzt werden müssen.**

Dieses Modul hat keine bedienbaren Statusvariablen und keine eigenen Aktionen.

## 9. Anhang

### 1. GUID der Module

| Modul         | Typ   | GUID                                   |
| :------------ | :---- | :------------------------------------- |
| GitHub-Status | Gerät | {F790E9C6-B6D5-4FF1-B521-0B65A4CDA907} |

### 2. Changelog

**Version 3.20:**  

> [!IMPORTANT]
>
> - Die Variable „Aktualisierung“ zeigt nur noch, wann GitHub die Statusseite zuletzt geändert hat. Den Zeitpunkt des Abrufs zeigt die neue Variable „Letzter Abruf“.
> - `GH_Update` liefert jetzt `true` bei Erfolg und `false`, wenn die Statusseite nicht erreichbar war.
> - Die Statusvariablen der Dienste und „Beeinträchtigungen“ haben den zusätzlichen Wert `5` für Wartung.

**Neue Funktionen und Aktionen:**  

- Das Abrufintervall ist einstellbar.  

**Neue Statusvariablen:**  

- „Störungen“, „Aktuelle Störung“ und „Letzter Abruf“. Sie werden beim Update auch bei bestehenden Instanzen angelegt.  

**Geändertes Verhalten:**  

- Ist die Statusseite nicht erreichbar, zeigen auch die Dienste „Statusseite nicht erreichbar“ statt ihres letzten Zustands.  

**Behobene falsche Werte in Statusvariablen:**  

- Wartungen wurden nicht angezeigt, die Variablen behielten ihren vorherigen Wert.  
- War die Statusseite nicht erreichbar, blieb „Beschreibung“ leer.  

**Fehlerbehebungen:**  

- War die Statusseite nicht erreichbar, standen neben der eigentlichen Meldung mehrere Folgefehler im Log.  
- Eine ungültige Antwort der Statusseite führte zu einem Abbruch statt zu einer Fehlermeldung.  

**Version 3.10:**  

- Version für Symcon 8.1  

**Version 3.01:**  

- Version für Symcon 7.0  

**Version 3.00:**  

- Statusmeldungen der Dienste erweitert  

**Version 2.10:**  

- Release für Symcon 5.1 und den Module Store  

**Version 2.00:**  

- Neu: Neue Statuspage von GitHub wird verwendet  
- Neu: Anpassungen für Symcon 5.1  

**Version 1.03:**  

- Neu: Übersetzungen für Symcon 4.3  

**Version 1.02:**  

- Fix: Timer in Create verschoben  

**Version 1.01:**  

- Readme und Doku erweitert  

**Version 1.0:**  

- Erstes Release  

### 3. Spenden

Schenkungen als Unterstützung für den Autor werden hier akzeptiert:  

PayPal:  
[![PayPal.Me](https://img.shields.io/badge/PayPal-Me-lightblue.svg)](https://paypal.me/Nall4chan)  

Wunschliste:  
[![Wunschliste](https://img.shields.io/badge/Wunschliste-Amazon-ff69fb.svg)](https://www.amazon.de/hz/wishlist/ls/YU4AI9AQT9F?ref_=wl_share)  

## 10. Lizenz

[CC BY-NC-SA 4.0](https://creativecommons.org/licenses/by-nc-sa/4.0/)  
