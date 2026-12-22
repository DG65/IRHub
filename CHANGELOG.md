# Changelog

## 0.9.6 (22.12.2026)

Anlass: Forum 22.12.2026 (Deckenventilator mit 16 Funktasten am RM4 Pro).
- Fehler behoben: Funksignale mit vorangestelltem Startpuls galten als „nicht lesbar“ und wurden nur grob verglichen; verschiedene Tasten wurden dadurch verwechselt oder zu einem Protokolleintrag zusammengefasst.
- Nicht in Bits lesbare Signale werden Puls für Puls über eine ganze Wiederholung verglichen statt zu 90 % über die ersten 48 Pulse.
- Sender-Erkennung: Die Adresse darf auch hinten im Signal stehen; welche Seite gilt, zeigt die zweite Taste.
- Neue Variable „Funk-Rohdaten (JSON)“ (`FunkRoh`): jedes empfangene Telegramm vollständig, vor Gruppierung und Erkennung.
- Der Broadlink wird nach einem Signal im selben Schritt neu scharf geschaltet statt erst im nächsten Sekundentakt.

## 0.9.5 (16.11.2026)

Anlass: Forum 15./16.11.2026 (Daikin FTXF mit SmartIR-Tabellen).
- Klimaanlage: Lamellen (Swing) wählbar, wenn die Codetabelle Swing-Stufen kennt (`swingModes`): Variable „Lamellen“, Auswahl in der Kachel, `IRKLIMA_SwingSetzen($id, $Stufe)`. Bisher galt immer die erste Stufe der Tabelle.
- Fehler behoben: Entfeuchten und Lüften fanden keinen Code, wenn die Tabelle sie temperaturunabhängig ablegt (SmartIR 5120: nur Temperatur „10“, Entfeuchten nur Lüfter „auto“). Für diese beiden Betriebsarten gilt ein einzelner Code jetzt für alle Temperaturen bzw. Lüfterstufen; Kühlen/Heizen bleiben temperaturgenau.
- Fehler behoben: Codes mit überzähligen Base64-Füllzeichen („==“, SmartIR 1115) galten als unlesbar; Home Assistant liest sie, IRHub jetzt auch.
- Lüfternamen ergänzt: Powerful, Maximum, Nacht, Niedrig–mittel, Mittel–hoch, Eco, Brise, Natürlich.

## 0.9.4 (09.11.2026)

- Formulare nicht mehr selbst übersetzt (Store-Checkliste Punkt 25, Review WPModbusHub 06.11.2026): feste Beschriftungen, Rückfragen und Optionen bleiben englischer Quelltext, die Konsole übersetzt sie über locale.json. Selbst übersetzt werden nur noch Texte mit eingesetzten Werten, Meldungen, Variablennamen, Listeninhalte und die Kacheln.
- Prüfstand bildet die Übersetzung der Konsole nach (auch bei UpdateFormField) und prüft, dass jeder feste Formulartext in locale.json steht.

## 0.9.3 (05.11.2026)

- Übersetzung über eine Merkliste statt eigener Tabelle: jeder Text wird Symcon höchstens einmal je Prozess vorgelegt, IRHub liest locale.json nicht mehr selbst. Grund: Die Store-Richtlinie erlaubt Dateizugriff nur als genehmigte Ausnahme (Verbund-Entscheidung 05.11.2026, SUITE.md Stolperstein 24, Vorbild WPModbusHub).

## 0.9.2 (05.11.2026)

- Übersetzung mit Zwischenspeicher (Verbund-Hinweis SUITE.md, Muster Automat): Symcons Translate() liest bei jedem Aufruf die locale.json, ein Formular braucht 70–180 Texte (Klima-Formular live 0,87 s). IRHub fragt jetzt nur einmal nach der Sprache und liest die Tabelle selbst; bei anderen Sprachen wird jeder Text einmal gefragt und gemerkt.

## 0.9.1 (04.11.2026)

Funde aus dem Live-Test auf Dietmars Symcon (englische Oberfläche):
- Broadlink-Gerät ohne Namen: Meldungen der Fernbedienung/Klimaanlage nennen jetzt die IP-Adresse statt „“.
- Codetabellen-Vorschläge: kein „… .“ mehr am Ende der Liste (die Anzahl steht schon im Satz).
- Klimaanlage: ein Sendefehler aus einem Skript (IRKLIMA_Setzen) stand doppelt im Meldungsfenster.

## 0.9.0 (04.11.2026)

- IRHub spricht Englisch: Quelltexte englisch, Deutsch über locale.json (Store-Regel). Formulare, Variablen, Meldungen, Kacheln, Export-Dateinamen, Datum und Dezimalzeichen folgen der Sprache von Symcon; README.en.md.
- Tastenfeld: englische Befehlsnamen („Volume up", „Power", „Channel down" …) werden wie deutsche eingeordnet.
- Gespeicherte Fehlertexte und Konfigurator-Funde erscheinen in der aktuellen Sprache, auch alte deutsche Einträge.
- Deutsch korrigiert: „1 Codetabelle passt zum Aufbau" (vorher „passen … die oberste zuerst").

## 0.8.0 (30.10.2026)

- Funk-Mitschnitt erkennt Sender: Festcode-Signale werden in Bits zerlegt und über ihre Adresse einem Sender zugeordnet (Sender und Taste in der Liste, Übersicht darüber; Schätzung).
- Export als Datei: Funk-Protokoll als CSV oder JSON, gelernte Befehle als CSV oder JSON; Befehls-JSON lässt sich wieder einlesen.
- Fehler behoben: Zwei Tasten eines Senders mit wenigen Bits Unterschied galten als dasselbe Signal (falsche Wiederholung, falsche Erkennung).

## 0.7.0 (29.10.2026)

- „🪟 Formular: Aufbau" (Verbund-Konvention SUITE.md 3a) in Broadlink-Gerät, Fernbedienung und Klimaanlage: je Bereich aufgeklappt, zugeklappt oder ausgeblendet und Position wählbar; Bereiche im Aktionsbereich werden innerhalb dieses Bereichs sortiert; „Auf Standard zurücksetzen".

## 0.6.0 (28.10.2026)

- Funk-Mitschnitt am Broadlink-Gerät (RM pro/pro+, RM4 pro, Standard aus): empfangene Funksignale mit Datum, Uhrzeit, Frequenz, Pulsfolge und Wiederholungen protokollieren; Eintrag direkt in eine Fernbedienung übernehmen; bekannte Signale werden erkannt (Variable „Erkanntes Funksignal" als Auslöser). Pausiert automatisch, während eine Fernbedienung lernt.

## 0.5.0 (25.10.2026)

- Klimaanlage als Kachel im Thermostat-Stil: Solltemperatur mit −/+ (gesammelt, einmal gesendet), Ein/Aus, Betriebsart, Lüfter, Raumtemperatur (automatisch vom Broadlink-Sensor, sonst wählbare Variable), Hinweis und Rücksprung bei fehlendem Code, „Erneut senden".
- Beide Kacheln: längere Fehlermeldungen werden umbrochen statt abgeschnitten.

## 0.4.0 (25.10.2026)

- Fernbedienung als Kachel: Tastenfeld mit Ein/Aus, Lautstärke- und Programmwippe, Steuerkreuz, Ziffernblock, Wiedergabe, Quellen und Szenen; automatische Einordnung nach dem Befehlsnamen, Gruppe/Symbol je Taste änderbar, Rückmeldung bei jedem Druck, Farbschema automatisch/hell/dunkel.
- Szenen: benannte Folgen als eigene Taste (IRHUB_Szene).
- Zifferntasten 0–9 lassen sich jetzt lernen; in Folgen gilt eine Zahl nur dann als Pause, wenn es keinen gleichnamigen Befehl gibt.

## 0.3.0 (25.10.2026)

- Lernen: Countdown-Balken von 30 auf 0 s unter den Lernknöpfen; das Hinweis-Popup beim Start entfällt, weil es den Countdown verdeckt hätte.
- Fernbedienung und Klimaanlage erklären die Schrittfolge beim Lernen direkt im Formular (Anregung aus dem ersten Praxistest).

## 0.2.1 (25.10.2026)

- Rückmeldungs-Hinweis im Formular verlinkt jetzt den IRHub-Thread im Symcon-Forum.

## 0.2.0 (25.10.2026)

- Klimaanlage: Protokollerkennung. Ein gelernter oder eingefügter Code (z. B. aus ioBroker/Home Assistant) wird zerlegt; IRHub nennt das Protokoll und schlägt passende SmartIR-Codetabellen vor, die sich mit einem Klick laden lassen.

## 0.1.1 (25.10.2026)

- Klimaanlage: SmartIR-Tabellen, die den Lüftungsbetrieb „fan" statt „fan_only" nennen (z. B. Beko, Dimplex, Galanz), zeigen die Betriebsart „Lüften" jetzt an und senden sie korrekt.

## 0.1.0 (25.10.2026)

- Erstes Release: Broadlink RM mini 3, RM pro/pro+, RM4 mini/pro/C, RM5 plus — lokal, ohne Cloud.
- Konfigurator: Suche per Broadcast und an eingetragene Adressen; zeigt unbekannte Kennungen und gesperrte Geräte.
- Broadlink-Gerät: Anmeldung mit automatischer Neuanmeldung, Watchdog-Ping, Temperatur/Feuchte, „Lokal entsperren".
- Fernbedienung: Infrarot und Funk lernen (Frequenzsuche oder feste Frequenz), testen vor dem Speichern, Import/Export, Folgen.
- Klimaanlage: Betriebsart, Solltemperatur, Lüfter; Lern-Assistent oder SmartIR-Codetabelle.
