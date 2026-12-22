# IRHub — Hinweise für die Arbeit an diesem Repository

## Einordnung

- **Eigenständiges DG65-Modul** (wie RoboHub/WarnHub), weder NRG-Stack noch DG65-Toolkit — Dietmars
  Entscheidung 25.10.2026. `library.json→name` = „IRHub". Übernimmt alle handwerklichen Verbund-
  Konventionen aus `/Users/dietmar/Nextcloud/Claude/SUITE.md` (Formular-Optik, Lizenz-Panel,
  Rückmeldungspflicht, Store-Checkliste, Stolpersteine).
- **Neubau, keine Fortführung** von Wolbolar/IPSymconBroadlinkRM (GPL-3 → kein Code daraus).
  Recherche und Befund Altmodul: `../Broadlink-Kickoff.md`, Protokoll-Kurzreferenz: `../Broadlink-Protokoll.md`.
- **Herstellerneutral gedacht:** Broadlink ist der erste Treiber (Splitter `IRHubBroadlink`).
  Kinder (Fernbedienung, Klima) sprechen nur `Aktion` + Base64-Code über die DataIDs; ein späterer
  Tasmota-/ESPHome-Splitter müsste dieselben Aktionen anbieten (Pulse über `IRHubCode::paketZuPulse`).
- Module/Präfixe: `IRHubKonfigurator` (IRCFG), `IRHubBroadlink` (IRBL, Splitter ohne Parent),
  `IRHubFernbedienung` (IRHUB), `IRHubKlima` (IRKLIMA). DataID Kind→Gerät `{5644728F-…}`,
  Gerät→Kind `{A0CFB438-…}`. Klassen/Präfixe/GUIDs eingefroren, sobald eine Instanz existiert.

## Zweisprachig (0.9.0, Muster RoboHub)

- Quelltexte englisch, Deutsch in `libs/locale.json` → `php .tools/locale-bauen.php` kopiert sie in alle vier
  Modulordner (Symcon liest locale.json nur dort). Bibliotheken übersetzen über `IRHubText::t()`, jedes Modul setzt
  im Konstruktor den Übersetzer. Kacheln: `KACHEL_TEXTE` je Modul + `T()` in module.html.
- Übersetzer der Module = `IRHubText::mitMerkliste()` (0.9.3): jeder Text höchstens einmal je Prozess über
  `Translate()` (liest locale.json bei jedem Aufruf, SUITE.md Stolperstein 24). Nie die locale.json selbst lesen
  (0.9.2 tat das; Store erlaubt Dateizugriff nur als Ausnahme). Prüfstand: bei Sprachwechsel `IRHubText::vergessen()`.
- **Formulare nicht selbst übersetzen (0.9.4, Store-Punkt 25):** feste `caption`/`label`/`confirm`/Optionen als englisches
  Literal ohne `t()`, die Konsole übersetzt sie (auch per UpdateFormField). `t()` nur für Texte mit Werten, Meldungen,
  Variablennamen, Listenwerte (übersetzt die Konsole nicht) und Kacheln. Prüfstand liest Formulare über `konsole()`.
- Sprachabhängig auch `IRHubText::dezimal()/zeit()` (Komma/Datum) und die Export-Dateinamen.
- Gespeicherte Anzeigetexte erst beim Anzeigen übersetzen (LetzterFehler mit `ALTE_FEHLERTEXTE`, Klima-Analyse
  `meldung`); alte deutsche Analyse-Texte bleiben bis zur nächsten Analyse deutsch.
- Prüfstand läuft auf Deutsch (muss grün sein); `.tools/test-englisch.inc.php` prüft Tabelle, Platzhalter, Kacheln und
  deutsche Reste in englischen Formularen. `IRHUB_SPRACHE=en` lässt den ganzen Prüfstand englisch laufen (Prüfungen mit
  deutschen Erwartungen werden dann rot, nichts darf abstürzen), `IRHUB_FORMULARE=1` zeigt alle Formulartexte.
- Begriff: Funk-Mitschnitt = „RF capture". Aliase in module.json bleiben deutsch (wie RoboHub).

## Lamellen/Swing (0.9.5)

- `IRHubKlimaTabelle::code(..., $swing)`: Ebenen je Betriebsart [Lüfter →] [Swing →] Temperatur; leere/unbekannte Swing-Stufe
  → erste. Zustand trägt `swing`, Variable `Swing` (Name „Lamellen“) nur bei ≥ 2 Stufen, Kachel `swingListe`.
- Temperaturunabhängig (`OHNE_TEMPERATUR` = dry, fan_only, fan): einzelner Code gilt für alle Temperaturen/Lüfter. Nur dort,
  sonst würde ein Kühlen-Code für eine falsche Temperatur gesendet.
- Daikin-Befund 15./16.11.2026 (Forum, Christian, FTXF, Fernbedienung ARC480A93): SmartIR 5120 (ARC433B51, Daikin-280-Rahmen
  `11 DA 27 00 …`, Byte 8 unteres Halbbyte = Swing) läuft bei ihm mit Swing; 1115 (ftxb-c) ist ein anderes Protokoll
  (`16 12 …`). Nicht gebaut: Swing-Halbbyte in Daikin-Codes selbst setzen, Export der Klima-Codes.

## Protokoll — belegte Fakten

- Referenz **DAB-LABS/broadlink-async 1.2.0** (MIT, von HA genutzt), nicht mjg59 0.19.0.
  Byte-Testfälle aus deren `tests/oracle/fixtures.json` stecken in `.tools/test-irhub.php`.
- Altes Format (rmmini/rmpro): `<I cmd>` + Daten, Antwortdaten ab 4 (inkl. AES-Auffüllung →
  `IRHubCode::zuschneiden`). Neues Format (rmminib/rm4*/rm5plus): `<H len+4><I cmd>`, Daten `[6:len+2]`.
- Nie `trim()` nach dem Entschlüsseln (Fehler des Altmoduls). Takt 8192/269 µs.
- Lernen: Gerät verlässt den Lernmodus still nach 25–40 s, jedes Senden beendet ihn → alle 15 s
  neu scharf, am Ende immer 0x1E. Funk: 0x19 halten → 0x1A pollen → 0x1B(MHz) → 0x04.
- Sperre: Discovery-Byte 0x7F; Auth −1 = in der App gesperrt (Status 201). „Lokal entsperren"
  (Byte 0x43 im 0x50-Paket, beginnt mit 4 Nullbytes) geht nur, wenn die Anmeldung klappt.
- Ping (0x26 = 1) im Abfragetakt — Firmware ≥ v53 startet ohne Cloud sonst neu.

## Kachel (0.4.0)

- `IRHubFernbedienung/module.html`, Daten aus `kachelDaten()` (`IRHubTasten::fuerKachel`), Tastendruck per
  `requestAction('Taste'|'Folge', Name)` → Rückmeldung per `UpdateVisualizationValue({rueck})`.
- Gruppe/Symbol je Befehl automatisch aus dem Namen (`IRHubTasten::REGELN`), überschreibbar in der
  Befehlsliste (onEdit → `TasteAnpassen`), Gruppe `aus` blendet aus. Szenen im Attribut `Szenen`.
- Rückmeldung als schwebende Einblendung unten (die Kachel ist oft niedriger als das Tastenfeld).
- Vorschau im Browser: `.vorschau/` (git-ignoriert) über `tile-preview` (launch.json im Arbeitsordner).
  Hell/dunkel/breit am 25.10.2026 angesehen; in Dietmars echter Kachel-Visualisierung noch nicht.

## Klima-Kachel (0.5.0)

- `IRHubKlima/module.html`, Daten aus `kachelDaten()`. Die Kachel schickt immer den kompletten Zustand
  (`requestAction('KachelZustand', JSON)`), −/+ werden 900 ms gesammelt. PHP wirft dabei nie, sondern
  antwortet mit Rückmeldung + gültigem Zustand (Rücksprung bei fehlendem Code). `KachelWiederholen`.
- Raumtemperatur: eigene Variable (`RaumTemperaturID`) vor Broadlink-Ident `Temperatur`; Beobachtung per
  VM_UPDATE, beim Symcon-Start erst nach IPS_KERNELSTARTED (Stolperstein 17). Formularzeile 🔗/✏️/ℹ️.
- Anlass: Dietmar 25.10.2026 — verlinkte Klima-Instanz zeigte als Kachel „nicht viel". Meine frühere
  Annahme „Standard-Variablen reichen" war falsch.

## Funk-Mitschnitt (0.6.0)

- Im Splitter (`IRHubBroadlink`), Property `Mitschnitt` (Standard aus) + `MitschnittMHz` (433,92). Timer 1 s:
  `find_rf_packet(MHz)` scharf, `check_data` abholen, nach jedem Signal und alle 15 s neu scharf.
- Kind-Aktionen lernen/sweep/funkSuchen/abholen → Pause 45 s; senden/abbrechen → neu scharf.
  Typ 0 (noch nicht per Hello gelernt) → warten, sonst falsches Paketformat.
- Protokoll im Attribut (max. 200), Wiederholung = ähnliches Signal ≤ 3 s (`IRHubCode::aehnlich`:
  Bits, sonst ein ganzer Rahmen Puls für Puls innerhalb Faktor 1,6). Erkennung gegen `IRHUB_Exportieren` aller Kinder.
- Übernahme per `IRHUB_Importieren`. Variablen `Funksignal`/`FunkErkannt` nur bei eingeschaltetem Mitschnitt.
- **Live bestätigt 28.10.2026:** bei Albin getestet, „funktioniert einwandfrei" (Dietmar). Welches Modell
  (RM pro+ oder RM4 pro) und welche Sender, ist nicht überliefert. Noch nicht gezielt gemessen: Lücke beim
  Neu-Scharfschalten, ob die Sensorabfrage (0x01/0x24) den Lernmodus beendet.

## Sender-Erkennung und Export (0.8.0)

- `IRHubCode::funkBits()`: Rahmen an langen Pausen trennen, Pulsbreiten-Paare zu Bits, häufigste Länge und
  Bitfolge. `funkSender()`: 24 Bit → Adresse Bit 0–15; 60–70 Bit → KeeLoq-Bauart, Seriennummer Bit 32–59;
  sonst vordere zwei Drittel. Sender-Nummern im Attribut `FunkSender` (bleiben stabil, Leeren setzt zurück).
- **Nur synthetische Signale geprüft**, an echten Sendern unbewiesen. Grenzen: gleiche DIP-Adresse fällt zusammen,
  andere Kodierungen (Manchester) = „nicht lesbar", Bit-Aufteilung ist Heuristik.
- `aehnlich()` vergleicht jetzt Bits, wenn beide lesbar sind (vorher galten Tasten mit 1–2 Bits Unterschied als gleich).
- **0.9.6 (Forum 22.12.2026, Martin/msiegw, 16 Tasten, RM4 Pro):** `rahmenBits()` prüft auch den Versatz um einen Startpuls
  (65 Pulse = Startpuls + 32 Bit). Adresse vorn oder hinten (`lage` in `FunkSender`), erst ab der zweiten Taste bekannt; 24 Bit
  und 60–70 Bit bleiben fest. `FunkRoh` = Rohdaten je Empfang. Neu scharf im selben Schritt (0x04 → 0x1B). **Nur an einem
  nachgebauten Signal geprüft**, Martins echte Mitschnitte stehen aus.
- Export per Button `download` + Data-URL (SDK ab 7.0, in echter Konsole noch nicht geklickt). Klima-Codes haben keinen Export.

## Formular: Aufbau (0.7.0, SUITE.md 3a)

- Im Trait `IRHubFormular::irhubFormular()`: Module übergeben Fachpanels und Aktions-Panels als Listen
  Schlüssel => Panel. Ab drei einklappbaren Panels erscheint das Aufbau-Panel (Property `FormLayout`).
- Aktions-Panels werden mitgesteuert, aber nur innerhalb von `actions` sortiert (mit EMS abgestimmt 29.10.).
- Schlüssel sind eingefroren (Klima: kachel, quelle, smartir, umfang, laden, lernen, finden; Fernbedienung:
  kachel, geraet, lernen, befehle, szenen; Broadlink: geraet, kinder, mitschnitt). Konfigurator hat nur 1 Panel.

## Offen / am echten Gerät prüfen

- **Live 25.10.2026:** Dietmar hat IRHub in seinem Symcon installiert, alle Instanzen ließen sich fehlerfrei
  anlegen. Veröffentlichung unter dem Namen „IRHub" beschlossen (Store-Beta), Forumstexte in
  `../forum-ankuendigung-irhub.md` und `../forum-antwort-broadlink-thread-irhub.md`.

- **Noch an keinem echten Broadlink getestet** (Stand 25.10.2026, Dietmar hat keins; Testgerät:
  Albins RM pro+, Typenschild FCC 2ACDZ-RMPRO, Kennung unbekannt). Erste Live-Prüfung: Suche,
  Anmeldung, IR lernen/senden, Funk lernen.
- 315-MHz-Typbyte 0xD7 vs. 0xB4 (Quellen widersprüchlich), RM5 plus Funk/Sensor, Sperrverhalten je Firmware.
- **Albins Klima: Home Deluxe Art. 15322** (Split 2,65 kW, R32). Zwei echte ioBroker-Codes dekodiert (25.10.2026):
  **TCL112-Protokoll** (Kopf ~3,1/1,6 ms, 14 Bytes LSB zuerst, `23 CB 26 01 00 …`, Byte 13 = Summe 0–12).
  EIN: `… 24 03 0A 7D … C3` (Ein, Kühlen, 31−10 = 21 °C), AUS: `… 20 01 05 43 … 7E`. Gleiche Belegung in
  SmartIR 1441 Akai, 1602 Beko, 1720 Erisson, 1860 Simbio, 2060 Dimplex, 2243 DeLonghi, 2520 Galanz → zuerst
  2243 oder 1602 probieren, sonst Lern-Assistent. Bit-Deutung von Byte 5–8 nur aus Vergleich, nicht belegt.
- **Protokollerkennung (0.2.0):** `IRHubCode::analysieren()` (erster Rahmen, Schwelle = Mitte zwischen
  kürzestem/längstem Space, LSB zuerst), Fingerabdrücke je Tabelle in `libs/IRHubSmartIR.json` (`fp`:
  Kopf, feste Bytes „..“ = veränderlich, Anzahl fester Bytes), Vergleich `IRHubKlimaTabelle::vorschlaege()`
  (≥ 4 feste Bytes, Kopf ±20 %). 293 von 332 Tabellen haben einen Fingerabdruck. Albins Codes →
  TCL112, Spitze Akai/Beko/DeLonghi/Galanz. Ausbaustufe 3
  (Codes aus dem Zustand berechnen, Port von home-assistant-libs/infrared-protocols, MIT; Gree,
  Fujitsu, Samsung, LG, Panasonic): nicht gebaut.
- Forum-Thread seit 25.10.2026: https://community.symcon.de/t/beta-modul-irhub-broadlink-fernbedienungen-und-klimaanlagen-lokal-in-ip-symcon-rm-mini-rm-pro-rm4/144771 (im Rückmeldungs-Panel verlinkt, 0.2.1).

## Prüfen vor jedem Push

`php .tools/test-irhub.php` (ohne Symcon, ohne Netz; simuliertes Gerät mit echter AES). Bei jedem
Live-Fund den Fall dort ergänzen und per Mutation zeigen, dass die Prüfung rot wird.
SmartIR-Verzeichnis neu erzeugen: `php .tools/smartir-verzeichnis.php <SmartIR-Klon>` (Stand muss
`IRHubKlimaTabelle::SMARTIR_STAND` entsprechen).
