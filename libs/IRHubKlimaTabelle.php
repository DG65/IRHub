<?php

declare(strict_types=1);

require_once __DIR__ . '/IRHubCode.php';
require_once __DIR__ . '/IRHubText.php';

// ===========================================================================
// Klima-Codetabelle: welcher IR-Code gehört zu welchem Zustand?
//
// Klima-Fernbedienungen senden bei jedem Tastendruck den KOMPLETTEN Zustand
// (Betriebsart, Lüfter, Solltemperatur). Die Tabelle folgt dem SmartIR-Format
// (smartHomeHub/SmartIR, MIT, © 2019 Vassilis Panos):
//   commands.off, commands[Betriebsart][Lüfter][Temperatur]
//   (optional eine Swing-Ebene zwischen Lüfter und Temperatur).
// Selbst gelernte Codes werden in dieselbe Form gebracht.
// ===========================================================================

class IRHubKlimaTabelle
{
    // Feste Werte der Variable „Betriebsart" (bleiben über Tabellenwechsel stabil).
    // Mehrere Schreibweisen derselben Betriebsart teilen sich einen Wert; eine Tabelle nutzt nur eine davon.
    // Namen englisch, übersetzt erst beim Anzeigen (betriebsartName()).
    public const BETRIEBSARTEN = [
        'auto'      => [0, 'Auto'],
        'cool'      => [1, 'Cool'],
        'heat'      => [2, 'Heat'],
        'dry'       => [3, 'Dry'],
        'fan_only'  => [4, 'Fan only'],
        'fan'       => [4, 'Fan only'],    // Schreibweise einiger SmartIR-Tabellen (Beko, Dimplex, Galanz)
        'heat_cool' => [5, 'Heat/Cool'],
    ];

    // Betriebsarten, die keine Solltemperatur kennen (ein Code gilt für alle Temperaturen).
    public const OHNE_TEMPERATUR = ['dry', 'fan_only', 'fan'];

    // Symbole der Betriebsarten auf der Kachel.
    public const SYMBOLE = [
        'auto' => '🔄', 'cool' => '❄️', 'heat' => '🔥', 'dry' => '💧', 'fan_only' => '🌀', 'fan' => '🌀', 'heat_cool' => '🌡️',
    ];

    // Lüfternamen englisch, übersetzt erst beim Anzeigen (luefterName()).
    public const LUEFTER_NAMEN = [
        'auto' => 'Auto', 'low' => 'Low', 'mid' => 'Medium', 'medium' => 'Medium', 'middle' => 'Medium',
        'high' => 'High', 'highest' => 'Highest', 'lowest' => 'Lowest', 'quiet' => 'Quiet', 'silent' => 'Quiet',
        'turbo' => 'Turbo', 'strong' => 'Strong', 'focus' => 'Focus', 'diffuse' => 'Diffuse', 'level1' => 'Level 1',
        'level2' => 'Level 2', 'level3' => 'Level 3', 'level4' => 'Level 4', 'level5' => 'Level 5',
        'powerful' => 'Powerful', 'top' => 'Maximum', 'night' => 'Night', 'lowmedium' => 'Low–medium', 'mediumhigh' => 'Medium–high',
        'econo' => 'Eco', 'breeze' => 'Breeze', 'nature' => 'Natural',
    ];

    public const SMARTIR_STAND = 'e4df2957ad915536f41ffb39daa96886d7cfe040';
    public const SMARTIR_URL = 'https://raw.githubusercontent.com/smartHomeHub/SmartIR/' . self::SMARTIR_STAND . '/codes/climate/%d.json';

    /** Ersatz für den Prüfstand: callable(int $nr): ?string */
    public static $ladeErsatz = null;

    /** SmartIR-Tabelle Nr. … von GitHub holen; null, wenn nicht erreichbar. */
    public static function herunterladen(int $nr): ?string
    {
        if (self::$ladeErsatz !== null) {
            return (self::$ladeErsatz)($nr);
        }
        $kontext = stream_context_create(['http' => ['timeout' => 15, 'ignore_errors' => true], 'ssl' => ['verify_peer' => true]]);
        $json = @file_get_contents(sprintf(self::SMARTIR_URL, $nr), false, $kontext);
        return is_string($json) && $json !== '' ? $json : null;
    }

    /**
     * SmartIR-JSON prüfen und alle Codes ins Broadlink-Base64 bringen.
     * Rückgabe: ['tabelle' => …] oder ['fehler' => Text].
     */
    public static function ausSmartIR(string $json): array
    {
        $d = json_decode($json, true);
        if (!is_array($d) || !isset($d['commands']) || !is_array($d['commands'])) {
            return ['fehler' => IRHubText::t('Not a SmartIR climate table (key "commands" is missing).')];
        }
        $controller = strtolower((string)($d['supportedController'] ?? 'Broadlink'));
        if ($controller !== 'broadlink') {
            return ['fehler' => IRHubText::t('This table is for "%s", not for Broadlink.', $d['supportedController'] ?? '?')];
        }
        $fehler = 0;
        $befehle = self::codesWandeln($d['commands'], $fehler);
        if ($fehler > 0) {
            return ['fehler' => IRHubText::t('%s codes in the table are not readable (encoding "%s").', $fehler, $d['commandsEncoding'] ?? '?')];
        }
        $modi = array_values(array_filter((array)($d['operationModes'] ?? []), static function ($m) {
            return isset(self::BETRIEBSARTEN[$m]);
        }));
        return ['tabelle' => [
            'quelle'      => 'SmartIR',
            'hersteller'  => (string)($d['manufacturer'] ?? ''),
            'modelle'     => array_map('strval', (array)($d['supportedModels'] ?? [])),
            'minTemp'     => (float)($d['minTemperature'] ?? 16),
            'maxTemp'     => (float)($d['maxTemperature'] ?? 30),
            'schritt'     => (float)($d['precision'] ?? 1) > 0 ? (float)($d['precision'] ?? 1) : 1.0,
            'betriebsarten' => $modi,
            'luefter'     => array_map('strval', (array)($d['fanModes'] ?? [])),
            'swing'       => array_map('strval', (array)($d['swingModes'] ?? [])),
            'befehle'     => $befehle,
        ]];
    }

    private static function codesWandeln($knoten, int &$fehler)
    {
        if (is_array($knoten)) {
            $aus = [];
            foreach ($knoten as $k => $v) {
                $aus[(string)$k] = self::codesWandeln($v, $fehler);
            }
            return $aus;
        }
        $e = IRHubCode::einlesen((string)$knoten);
        if (!isset($e['paket'])) {
            $fehler++;
            return '';
        }
        return IRHubCode::base64($e['paket']);
    }

    /** Leere Lerntabelle aus den Einstellungen. */
    public static function lernTabelle(array $modi, array $luefter, float $min, float $max, float $schritt, array $codes): array
    {
        $befehle = ['off' => $codes['off'] ?? ''];
        foreach ($modi as $m) {
            foreach ($luefter as $l) {
                foreach (self::temperaturen($min, $max, $schritt) as $t) {
                    $befehle[$m][$l][self::tempSchluessel($t, $schritt)] = $codes[self::schluessel($m, $l, $t, $schritt)] ?? '';
                }
            }
        }
        return [
            'quelle' => 'gelernt', 'hersteller' => '', 'modelle' => [],
            'minTemp' => $min, 'maxTemp' => $max, 'schritt' => $schritt,
            'betriebsarten' => $modi, 'luefter' => $luefter, 'swing' => [], 'befehle' => $befehle,
        ];
    }

    public static function temperaturen(float $min, float $max, float $schritt): array
    {
        $aus = [];
        $schritt = $schritt > 0 ? $schritt : 1.0;
        for ($i = 0; $min + $i * $schritt <= $max + 1e-6 && $i < 200; $i++) {
            $aus[] = round($min + $i * $schritt, 1);
        }
        return $aus;
    }

    public static function tempSchluessel(float $t, float $schritt): string
    {
        return fmod($schritt, 1.0) == 0.0 ? (string)(int)round($t) : rtrim(rtrim(number_format($t, 1, '.', ''), '0'), '.');
    }

    /** Eindeutiger Schlüssel einer Lern-Kombination. */
    public static function schluessel(string $modus, string $luefter, float $t, float $schritt): string
    {
        return $modus . '|' . $luefter . '|' . self::tempSchluessel($t, $schritt);
    }

    /**
     * Code für einen Zustand suchen; null, wenn die Tabelle keinen hat. Aufbau je Betriebsart (SmartIR):
     * [Lüfter →] [Swing →] Temperatur → Code. Fehlt eine Ebene, wird sie übersprungen. Bei den temperatur-
     * unabhängigen Betriebsarten (Entfeuchten, Lüften) gilt ein einzelner Eintrag für alle Lüfterstufen bzw.
     * Temperaturen (SmartIR 5120: „dry" nur mit Lüfter „auto", beide nur unter Temperatur „10").
     * $swing: gewünschte Swing-Stufe; leer oder unbekannt → erste Stufe der Tabelle.
     */
    public static function code(array $tab, bool $ein, string $modus, string $luefter, float $temp, string $swing = ''): ?string
    {
        $b = $tab['befehle'] ?? [];
        if (!$ein) {
            $off = $b['off'] ?? '';
            if (is_array($off)) {
                $off = (string)reset($off);
            }
            return $off !== '' ? $off : null;
        }
        $ebene = $b[$modus] ?? null;
        $unabhaengig = in_array($modus, self::OHNE_TEMPERATUR, true);
        // Lüfterebene: Schlüssel aus der Lüfterliste der Tabelle.
        if (is_array($ebene) && !self::istTemperaturEbene($ebene) && self::istEbeneAus($ebene, (array)($tab['luefter'] ?? []), $luefter)) {
            $ebene = $ebene[$luefter] ?? ($unabhaengig && count($ebene) === 1 ? reset($ebene) : null);
        }
        // Swing-Ebene: gewünschte Stufe, sonst die erste.
        if (is_array($ebene) && !self::istTemperaturEbene($ebene)) {
            $ebene = ($swing !== '' && isset($ebene[$swing])) ? $ebene[$swing] : reset($ebene);
        }
        if (!is_array($ebene)) {
            return is_string($ebene) && $ebene !== '' ? $ebene : null;
        }
        foreach ([self::tempSchluessel($temp, (float)($tab['schritt'] ?? 1)), (string)(int)round($temp), number_format($temp, 1, '.', '')] as $k) {
            if (isset($ebene[$k]) && is_string($ebene[$k]) && $ebene[$k] !== '') {
                return $ebene[$k];
            }
        }
        // Temperaturunabhängige Betriebsart: nur ein Code (SmartIR legt ihn unter irgendeine Temperatur, z. B. „10").
        if ($unabhaengig && count($ebene) === 1 && is_string(reset($ebene)) && reset($ebene) !== '') {
            return (string)reset($ebene);
        }
        return null;
    }

    /** Gehören die Schlüssel dieser Ebene zur Liste (z. B. Lüfterstufen)? */
    private static function istEbeneAus(array $ebene, array $liste, string $gesucht): bool
    {
        $liste[] = $gesucht;
        foreach (array_keys($ebene) as $k) {
            if (in_array((string)$k, $liste, true)) {
                return true;
            }
        }
        return false;
    }

    private static function istTemperaturEbene(array $ebene): bool
    {
        foreach (array_keys($ebene) as $k) {
            if (!is_numeric($k)) {
                return false;
            }
        }
        return count($ebene) > 0;
    }

    /**
     * Passende SmartIR-Tabellen zu einem Klima-Code (Fingerabdrücke aus libs/IRHubSmartIR.json):
     * gleiche Byteanzahl, Kopf ±20 %, und jedes Byte, das in der Tabelle immer gleich ist,
     * stimmt auch im Code überein. Mindestens 4 feste Bytes, sonst ist der Vergleich zu schwach.
     * Rückgabe: Liste [nr, hersteller, modelle, fest], die genauesten zuerst.
     */
    public static function vorschlaege(array $analyse, array $verzeichnis): array
    {
        $bytes = $analyse['bytes'];
        $treffer = [];
        foreach ($verzeichnis as $e) {
            $fp = $e['fp'] ?? null;
            if (!is_array($fp) || (int)$fp['f'] < 4 || strlen((string)$fp['b']) !== 2 * count($bytes)) {
                continue;
            }
            if (abs($analyse['kopf'][0] - $fp['k'][0]) > 0.2 * $fp['k'][0] || abs($analyse['kopf'][1] - $fp['k'][1]) > 0.2 * $fp['k'][1]) {
                continue;
            }
            $passt = true;
            foreach (str_split((string)$fp['b'], 2) as $i => $hex) {
                if ($hex !== '..' && hexdec($hex) !== $bytes[$i]) {
                    $passt = false;
                    break;
                }
            }
            if ($passt) {
                $treffer[] = ['nr' => (int)$e['nr'], 'hersteller' => (string)$e['hersteller'], 'modelle' => (string)$e['modelle'], 'fest' => (int)$fp['f']];
            }
        }
        usort($treffer, static function ($a, $b) {
            return [$b['fest'], $a['hersteller'], $a['nr']] <=> [$a['fest'], $b['hersteller'], $b['nr']];
        });
        return $treffer;
    }

    /** Anzeigename einer Lüfterstufe (übersetzt); unbekannte Stufen behalten ihren SmartIR-Schlüssel. */
    // Swing-Stufen (SmartIR „swingModes") englisch, übersetzt erst beim Anzeigen (swingName()).
    public const SWING_NAMEN = [
        'on' => 'On', 'off' => 'Off', 'swing' => 'Swing', 'stop' => 'Stop', 'stop_swing' => 'Stopped',
        'swing_eko' => 'Swing (eco)', 'stop_swing_eko' => 'Stopped (eco)', 'auto' => 'Auto',
        'vertical' => 'Vertical', 'horizontal' => 'Horizontal', 'both' => 'Both',
    ];

    public static function swingName(string $s): string
    {
        $name = self::SWING_NAMEN[strtolower($s)] ?? null;
        return $name === null ? ucfirst(str_replace('_', ' ', $s)) : IRHubText::t($name);
    }

    public static function luefterName(string $l): string
    {
        $name = self::LUEFTER_NAMEN[strtolower($l)] ?? null;
        return $name === null ? $l : IRHubText::t($name);
    }

    /** Anzeigename einer Betriebsart (übersetzt); unbekannte behalten ihren SmartIR-Schlüssel. */
    public static function betriebsartName(string $m): string
    {
        $name = self::BETRIEBSARTEN[$m][1] ?? null;
        return $name === null ? $m : IRHubText::t($name);
    }

    /** Anzahl vorhandener Codes / Kombinationen insgesamt. */
    public static function abdeckung(array $tab): array
    {
        $da = 0;
        $alle = 0;
        array_walk_recursive($tab['befehle'], static function ($v) use (&$da, &$alle) {
            $alle++;
            if ($v !== '') {
                $da++;
            }
        });
        return [$da, $alle];
    }
}
