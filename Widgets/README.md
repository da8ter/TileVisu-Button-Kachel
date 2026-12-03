# Button Kachel

![Button Kachel](https://github.com/da8ter/images/blob/1c5fe63e9757e81e6d8c4c84a63e0b39fa00247c/button-kachel2.jpg)

Support: https://community.symcon.de/t/html-kachelsammlung-bewohnerstatus-waermepumpe-etc/

### Inhaltsverzeichnis

1. [Funktionsumfang](#1-funktionsumfang)
2. [Voraussetzungen](#2-voraussetzungen)
3. [Software-Installation](#3-software-installation)
4. [Einrichten der Instanzen in Symcon](#4-einrichten-der-instanzen-in-symcon)
5. [Kachelkonfiguration](#5-Kachelkonfiguration)

### 1. Funktionsumfang

* Die "Button- Kachel" ermöglicht es bis zu 10 Button in einer Kachel abzubilden. Möglich ist das schalten einer Bool-Variable. Der Inhalt eines Button kann frei konfiguriert werden. Möglich ist die Anzeige von: Icon, Variablen-Wert, Variablen-Name oder einem freien Text. Wie bei all meinen Kacheln kann das Aussehen weitestgehend frei konfiguriert werden. Möglich sind eigene Hintergrundbilder (inkl. einstellbarer Transparenz), Hintergrundfarben und Schriftgrößen.

### 2. Voraussetzungen

- Symcon ab Version 8.1

### 3. Software-Installation

* Über den Module Store
* Über das Module Control folgende URL hinzufügen
https://github.com/da8ter/TileVisu-Button-Kachel.git


### 4. Einrichten der Instanzen in Symcon

 Unter 'Instanz hinzufügen' kann die Button-Kachel mithilfe des Schnellfilters gefunden werden. (Suchbegriff: Button, TileVisu oder Kachel)
	- Weitere Informationen zum Hinzufügen von Instanzen in der [Dokumentation der Instanzen](https://www.symcon.de/service/dokumentation/konzepte/instanzen/#Instanz_hinzufügen)

### 5. Kachelkonfiguration

Grundsätzlicher Hinweis:
Standardmäßig sind alle Objekte in der Kachelansicht ausgeblendet. Sie werden nur angezeigt, wenn du sie entsprechend konfigurierst. Änderungen werden mit „Übernehmen“ sofort in einer offenen Kachel sichtbar.

__Kacheldesign__
Name     | Beschreibung
-------- | ------------------
Standard-Hintergrundbild|Ein-/Ausschalten des Standard-Hintergrundbildes (bei neuen Instanzen aus).
Hintergrundbild|Auswahl eines eigenen Medienobjekts als Hintergrund.
Transparenz Bild|Einstellung der Transparenz des Hintergrundbildes, um es abzudunkeln oder farblich anzupassen. 
Bildanzeige|Wie das Bild in der Kachel sitzt: Kachel ausfüllen (Vorgabe, schneidet überstehende Ränder ab), auf Breite skalieren, auf Höhe skalieren oder ganz anzeigen.
Kachelhintergrundfarbe|Farbe des Kachelhintergrunds (mit Bild nur bei eingestellter Bildtransparenz sichtbar). Vorgabe: transparent, die Kachel zeigt dann die Kachelfarbe der Visualisierung.

__Schalter__
Name     | Beschreibung
-------- | ------------------
Schalter1|Bool-Variable, die geschaltet werden soll. Icon und Farbe des Buttons kommen aus ihrer Darstellung (Schalter, Aufzählung oder Wertanzeige; bei älteren Variablen aus dem Variablenprofil). Ist dort keine Farbe eingestellt, wird nur der Text angezeigt und kein farbiger Button.
Einstellung|Öffnet ein Fenster mit weiteren Konfigurationsmöglichkeiten.
Schriftgröße|Schriftgröße der Buttonbeschriftung in Pixeln (8 bis 500). Werte aus Version 1.0 (em) werden beim Update umgerechnet.
Buttonbreite 100%|Jeder Button nimmt die ganze Breite der Kachel ein; die Mindestbreite der einzelnen Buttons gilt dann nicht.
Eckenradius|Rundung der Button-Ecken in Pixeln (Vorgabe 5).
Abstand zwischen den Buttons|Abstand in Pixeln (Vorgabe 10): seitlich der Wert selbst, zwischen den Zeilen das 1,6-Fache.
Wenn die Kachel zu schmal ist|Buttons umbrechen (Vorgabe) oder waagerecht scrollen. Beim Scrollen bleibt die Scrollleiste unsichtbar und die Buttons laufen links und rechts bis an den Kachelrand; gewischt wird mit dem Finger, am Rechner mit dem Mausrad.
Schalter 2 bis 10|siehe Schalter 1

__Einstellungen__
Name     | Beschreibung
-------- | ------------------
Mindestbreite|Die Mindestbreite des Buttons in Pixel. Längere Texte oder eine größere Schrift machen den Button breiter. Sinnvoll z.B., wenn der Aus-Status eine andere Textlänge hat als der Ein-Status: Mit passender Mindestbreite springt der Button beim Schalten nicht. Beim Umbrechen wird ein Button nie breiter als die Kachel: Zu langer Text endet mit „…“, das Icon bleibt ganz. Beim waagerechten Scrollen wird nicht gekürzt.
Variablenname anzeigen|Anzeige des Variablennamen aus- oder einschalten.
Icon anzeigen|Anzeige des Icons aus der Darstellung (Option, Intervall oder Schalter) aus- oder einschalten.
Variablen-Icon anzeigen|Zeigt statt des Assiziations-Icon das Variablen-Icon an.
Wert anzeigen|Anzeige des Variablenwert aus- oder einschalten.
Variablen-Farbe verwenden|Ein (Vorgabe): Button in der Farbe aus Darstellung oder Profil. Aus: Button ohne Farbe.
Variablennamen überschreiben|Der eingegebenen Text wird an stelle des Variabelnnamen angezeigt.
