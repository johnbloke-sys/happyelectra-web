<?php
/* Gesplitste botkennis op basis van labels (opdracht 75, 29-12-2026).
 * - Bronnen kennis/nl.txt en kennis/koken.json blijven ongewijzigd.
 * - Elk stuk krijgt een label in kennis/labels.json. Een nieuw stuk zonder label gaat naar geen enkele bot.
 * - Vergoedingen en prijzen per stad komen rechtstreeks uit steden.js en rekenhart.js (zoals Zuri doet).
 * - De vaste kennis per bot begint elke keer byte-voor-byte precies hetzelfde (voor korting bij Google).
 * - Werkt zonder mbstring.
 */
if (isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) { http_response_code(404); exit; }

require_once __DIR__ . '/bot_kern.php';

function ak_kennis_split_nl($web) {
  $web = (string)preg_replace('/^\x{feff}/u', '', (string)$web);
  if (strncmp($web, 'Openbare teksten van happyelectra.africa', 40) !== 0) return [];
  $delen = preg_split('/(?m)(?=^### )/', $web);
  if (!is_array($delen)) return [];
  $uit = [];
  foreach ($delen as $i => $tekst) {
    $trim = trim($tekst);
    if ($trim === '') continue;
    $eerste = strtok($trim, "\r\n");
    $sleutel = $i === 0 ? '__kop__' : trim((string)$eerste);
    $uit[] = ['sleutel' => $sleutel, 'tekst' => $trim];
  }
  return $uit;
}

function ak_kennis_labels($lblPad = null) {
  $pad = $lblPad ?: dirname(__DIR__) . '/kennis/labels.json';
  $raw = @file_get_contents($pad);
  $j = is_string($raw) ? json_decode($raw, true) : null;
  if (!is_array($j) || empty($j['geldig']) || !is_array($j['geldig']) || !isset($j['nl'], $j['koken']) || !is_array($j['nl']) || !is_array($j['koken'])) {
    return null;
  }
  return $j;
}

function ak_kennis_geldige_labels($lijst, $geldig) {
  if (!is_array($lijst) || !$lijst) return [];
  $uit = [];
  foreach ($lijst as $l) {
    if (is_string($l) && in_array($l, $geldig, true)) $uit[] = $l;
  }
  return count($uit) === count($lijst) ? $uit : [];
}

/* Controleert of elk stuk in nl.txt en koken.json een geldig label heeft in labels.json. */
function ak_kennis_controle($nlPad = null, $koPad = null, $lblPad = null) {
  $map = dirname(__DIR__) . '/kennis';
  $web = (string)@file_get_contents($nlPad ?: $map . '/nl.txt');
  $ko = json_decode((string)@file_get_contents($koPad ?: $map . '/koken.json'), true);
  $lbl = ak_kennis_labels($lblPad);
  if (!$lbl || !is_array($ko)) {
    return ['ok' => false, 'zonder_label' => ['bronbestand onleesbaar'], 'ongeldig_label' => [], 'overbodig_label' => []];
  }
  $geldig = $lbl['geldig'];
  $zonder = [];
  $ongeldig = [];
  $gezienNl = [];
  foreach (ak_kennis_split_nl($web) as $s) {
    $k = $s['sleutel'];
    $gezienNl[$k] = true;
    if (!array_key_exists($k, $lbl['nl'])) {
      $zonder[] = 'nl.txt: ' . $k;
    } elseif (!ak_kennis_geldige_labels($lbl['nl'][$k], $geldig)) {
      $ongeldig[] = 'nl.txt: ' . $k;
    }
  }
  $gezienKo = [];
  foreach ($ko as $r) {
    $v = isset($r['Vraag']) && is_string($r['Vraag']) ? $r['Vraag'] : '';
    if ($v === '') continue;
    $gezienKo[$v] = true;
    if (!array_key_exists($v, $lbl['koken'])) {
      $zonder[] = 'koken.json: ' . $v;
    } elseif (!ak_kennis_geldige_labels($lbl['koken'][$v], $geldig)) {
      $ongeldig[] = 'koken.json: ' . $v;
    }
  }
  $overbodig = [];
  foreach (array_keys($lbl['nl']) as $k) {
    if (!isset($gezienNl[$k])) $overbodig[] = 'nl.txt: ' . $k;
  }
  foreach (array_keys($lbl['koken']) as $v) {
    if (!isset($gezienKo[$v])) $overbodig[] = 'koken.json: ' . $v;
  }
  return [
    'ok' => empty($zonder) && empty($ongeldig),
    'zonder_label' => $zonder,
    'ongeldig_label' => $ongeldig,
    'overbodig_label' => $overbodig
  ];
}

function ak_kennis_rekenhart() {
  static $cache = null;
  if ($cache !== null) return $cache;
  $raw = (string)@file_get_contents(dirname(__DIR__) . '/rekenhart.js');
  if (!preg_match('/window\.HE_REKENHART\s*=\s*(\{.*\})\s*;/s', $raw, $m)) return $cache = [];
  $j = json_decode($m[1], true);
  return $cache = is_array($j) ? $j : [];
}

function ak_kennis_nl_getal($x, $maxDec = 2) {
  $x = (float)$x;
  if (abs($x - round($x)) < 1e-6) {
    return number_format(round($x), 0, ',', '.');
  }
  $s = number_format($x, $maxDec, ',', '.');
  return rtrim(rtrim($s, '0'), ',');
}

function ak_kennis_taak_namen() {
  return [
    'DC-T0' => 'Erf-tip: past deze binnenplaats',
    'DC-T0b' => 'Atelier-tip: past dit naai-atelier',
    'DC-T1a' => '5 Gesprekken met wasvrouwen',
    'DC-T1b' => '5 Gesprekken over koken',
    'DC-T1c' => '2 Gesprekken met mogelijke ondernemers',
    'DC-T1d' => '5 Gesprekken met kleermakers',
    'DC-T2b' => 'Atelier-bezoek',
    'DC-T5d' => 'Markt: onderdelen voor naaien',
    'DC-T2' => 'Erf-bezoek',
    'DC-T3' => 'Prijzen in winkels in je buurt',
    'DC-T4' => 'Prijzen via bellen en WhatsApp',
    'DC-T5a' => 'Markt, deel 1: staal, bouten en maakwerk',
    'DC-T5b' => 'Markt, deel 2: elektra, zon en motor',
    'DC-T5c' => 'Markt, deel 3: kunststof, vaten en overig',
    'DC-T6' => 'Prijzen op AliExpress',
    'DC-T7' => '8 Vragen aan een vakman',
    'LANG-T1' => 'Vind iemand die Wolof nakijkt',
    'LANG-T2' => 'Kijk 40 woorden na',
    'LANG-T3' => 'Kijk 150 zinnen na',
    'LANG-T4' => 'Lees 30 zinnen en vertel terug',
    'LANG-T5' => 'Vind iemand die Kinyarwanda nakijkt',
    'LANG-T6' => 'Kijk 40 woorden na',
    'LANG-T7' => 'Kijk 150 zinnen na',
    'LANG-T8' => 'Lees 30 zinnen en vertel terug'
  ];
}

/* Rechtstreeks uit rekenhart.js en steden.js (geen losse tekst, geen JavaScript uitvoeren). */
function ak_kennis_steden_blok($metTaken = true) {
  $rh = ak_kennis_rekenhart();
  $sd = bot_steden();
  $steden = $sd['steden'] ?? [];
  $kumasi = $steden['kumasi'] ?? null;
  $koers = ($kumasi && !empty($kumasi['koers'])) ? (float)$kumasi['koers'] : (float)($rh['koers'] ?? 13.0);
  $munt = ($kumasi && !empty($kumasi['munt'])) ? $kumasi['munt'] : 'GH₵';

  $regels = [];
  $regels[] = 'PRIJZEN EN SCHATTINGEN (rechtstreeks uit rekenhart.js)';
  $regels[] = 'Alle bedragen zijn schattingen. Wij verhuren alleen; niets is te koop.';

  // Wasmachine (ZonTon, SunSpin)
  $regels[] = ak_washuur();

  // Alles-Koker en Zonkist
  $ak = $rh['koken']['huur_alleskoker'] ?? null;
  if (is_array($ak) && !empty($ak['basis']) && $koers > 0) {
    $regels[] = 'Alles-Koker huren (schatting Kumasi): ' . $munt . ' ' . ak_kennis_nl_getal($ak['basis'], 2)
      . ' per maand (laag ' . $munt . ' ' . ak_kennis_nl_getal($ak['laag'], 2) . ', hoog ' . $munt . ' ' . ak_kennis_nl_getal($ak['hoog'], 2)
      . '; ongeveer € ' . number_format((float)$ak['basis'] / $koers, 2, ',', '') . ' per maand).';
  }
  $zk = $rh['koken']['abon_zonkist'] ?? null;
  if (is_array($zk) && !empty($zk['basis'])) {
    $regels[] = 'Zonkist koken op zon (schatting Kumasi): ' . $munt . ' ' . ak_kennis_nl_getal($zk['basis'], 2)
      . ' per maand (laag ' . $munt . ' ' . ak_kennis_nl_getal($zk['laag'], 2) . ', hoog ' . $munt . ' ' . ak_kennis_nl_getal($zk['hoog'], 2) . ').';
  }
  $ps = $rh['pers']['bijdrage_week'] ?? null;
  if (is_array($ps) && !empty($ps['basis'])) {
    $regels[] = 'Natte Kleding Pers (schatting Kumasi): ' . $munt . ' ' . ak_kennis_nl_getal($ps['basis'], 2)
      . ' per week (laag ' . $munt . ' ' . ak_kennis_nl_getal($ps['laag'], 2) . ', hoog ' . $munt . ' ' . ak_kennis_nl_getal($ps['hoog'], 2) . ').';
  }
  $na = $rh['naaien']['bijdrage_week_eur'] ?? null;
  if (is_array($na) && !empty($na['basis'])) {
    $regels[] = 'Naaien op zonnestroom (Solar Sewing Hub, ' . (int)($rh['naaien']['plekken'] ?? 4) . ' plekken): schatting € '
      . ak_kennis_nl_getal($na['basis'], 2) . ' per week (laag € ' . ak_kennis_nl_getal($na['laag'], 2) . ', hoog € ' . ak_kennis_nl_getal($na['hoog'], 2) . ').';
  }
  $ht = $rh['heet']['heet_maand'] ?? null;
  if (is_array($ht) && !empty($ht['basis'])) {
    $regels[] = 'ZonTap heet water (schatting Kumasi): ' . $munt . ' ' . ak_kennis_nl_getal($ht['basis'], 2)
      . ' per maand (laag ' . $munt . ' ' . ak_kennis_nl_getal($ht['laag'], 2) . ', hoog ' . $munt . ' ' . ak_kennis_nl_getal($ht['hoog'], 2) . ').';
  }

  $regels[] = '';
  $regels[] = 'VERGOEDINGEN, MOBIEL GELD EN STROOMPRIJS PER STAD (rechtstreeks uit steden.js)';
  $regels[] = 'Alle bedragen zijn schattingen. Telefoondata en, waar nodig, vervoer zitten erin. Op het taakbord van de stad staat welke taken nu open zijn. De vergoeding geldt als John de taak heeft goedgekeurd.';

  $namen = ak_kennis_taak_namen();
  $vasteCodes = ['DC-T0', 'DC-T0b', 'DC-T1a', 'DC-T1b', 'DC-T1c', 'DC-T1d', 'DC-T2b', 'DC-T5d', 'DC-T2', 'DC-T3', 'DC-T4', 'DC-T5a', 'DC-T5b', 'DC-T5c', 'DC-T6', 'DC-T7'];

  foreach ($steden as $key => $s) {
    $stroomTxt = $s['stroom'] > 0 ? ($s['munt'] . ' ' . ak_kennis_nl_getal($s['stroom'], 3) . ' per kWh') : 'onbekend';
    $regels[] = '';
    $regels[] = 'Stad: ' . $s['naam'] . ($s['land'] !== '' ? ' (' . $s['land'] . ')' : '')
      . '. Munt: ' . $s['munt'] . '. Betalen gaat via ' . $s['geld'] . '. Stroomprijs, schatting: ' . $stroomTxt . '.';
    $regels[] = 'Link: https://happyelectra.africa/#data-collector/' . $key;
    if ($metTaken) {
      $codes = $vasteCodes;
      if (!empty($sd['taal'][$key])) {
        foreach (array_keys($sd['taal'][$key]) as $lc) $codes[] = $lc;
      }
      foreach ($codes as $code) {
        $info = bot_taak_info($key, $code);
        if (!$info) continue;
        $naam = $namen[$code] ?? $code;
        $bedragNl = number_format($info['bedrag'], 0, ',', '.');
        $regels[] = 'Taak in ' . $s['naam'] . ': ' . $naam . ' | vergoeding ' . $s['munt'] . ' ' . $bedragNl . ' (' . $info['minuten_tekst'] . ' min)';
      }
    }
  }

  return implode("\n", $regels);
}

/* Bouwt het vaste kennisblok (byte-voor-byte identiek per bot) + optioneel taakhulp achteraan. */
function ak_kennis_bouw($doelLabel, $hulp = false, $opt = []) {
  $map = dirname(__DIR__) . '/kennis';
  $web = (string)@file_get_contents($opt['nl'] ?? ($map . '/nl.txt'));
  $ko = json_decode((string)@file_get_contents($opt['koken'] ?? ($map . '/koken.json')), true);
  $lbl = ak_kennis_labels($opt['labels'] ?? null);
  if (!$lbl || !is_array($ko) || count($ko) < 5) return '';
  $secties = ak_kennis_split_nl($web);
  if (count($secties) < 5) return '';

  $geldig = $lbl['geldig'];
  $koTekst = "KOKEN MET DE ALLES-KOKER\n";
  foreach ($ko as $r) {
    $v = isset($r['Vraag']) && is_string($r['Vraag']) ? $r['Vraag'] : '';
    if ($v === '' || !isset($lbl['koken'][$v])) continue; // geen label -> gaat naar geen enkele bot
    $ls = ak_kennis_geldige_labels($lbl['koken'][$v], $geldig);
    if (!in_array($doelLabel, $ls, true)) continue;
    $koTekst .= 'VRAAG: ' . $v
      . "\nKORT: " . $r['Kort antwoord']
      . (isset($r['Alle details']) ? "\nDETAILS: " . $r['Alle details'] : '')
      . (isset($r['Let op']) ? "\nLET OP: " . $r['Let op'] : '')
      . (isset($r['Hoe zeker?']) && $r['Hoe zeker?'] === 'Eerst meten' ? "\nNOG NIET GEMETEN" : '')
      . "\nWIE: " . (isset($r['Wie vertelt het?']) ? $r['Wie vertelt het?'] : '')
      . "\n\n";
  }

  $siteDelen = [];
  $taakhulpDelen = [];
  foreach ($secties as $s) {
    $k = $s['sleutel'];
    if (!isset($lbl['nl'][$k])) continue; // geen label -> gaat naar geen enkele bot
    $ls = ak_kennis_geldige_labels($lbl['nl'][$k], $geldig);
    if (in_array($doelLabel, $ls, true)) {
      $siteDelen[] = $s['tekst'];
    } elseif ($hulp && in_array('taakhulp', $ls, true)) {
      $taakhulpDelen[] = $s['tekst'];
    }
  }
  if (!$siteDelen) return '';

  // Vaste kennis eerst (identiek voor korting bij Google): koken + live steden/rekenhart + tekst van de site.
  $metTaken = ($doelLabel === 'publiek');
  $vast = $koTekst
    . "\n" . ak_kennis_steden_blok($metTaken)
    . "\n\nTEKST VAN DE SITE\n" . implode("\n\n", $siteDelen);

  // Eventuele dynamische antwoorden van John komen NA het vaste blok.
  $J = json_decode((string)@file_get_contents(ak_map() . '/he_ak_v.json'), true);
  $john = "ANTWOORDEN VAN JOHN\n";
  foreach (is_array($J) && isset($J['v']) ? $J['v'] : [] as $x) {
    if (!empty($x['a'])) $john .= 'VRAAG: ' . $x['v'] . "\nANTWOORD: " . $x['a'] . "\n\n";
  }

  // Optionele vragenlijsten komen helemaal achteraan, zodat de vaste prefix altijd gelijk blijft.
  $uit = $vast . "\n\n" . $john;
  if ($hulp && $taakhulpDelen) {
    $uit .= "\n\nVRAGENLIJSTEN\n" . implode("\n\n", $taakhulpDelen);
  }
  return $uit;
}

/* Kiest het juiste publieke kennisdeel per bot + voegt voor Kofi Bouwer/Senior de serverlagen toe. */
function ak_kennis_voor($v, $hulp = false, $opt = []) {
  $coach = isset($v['coach']) && $v['coach'] === 'kofi' ? 'kofi' : 'ama';
  $doel = $coach === 'kofi' ? 'kofi' : 'publiek';
  $basis = ak_kennis_bouw($doel, $hulp, $opt);
  if ($basis === '') return '';
  return kofi_kennis($v, $basis);
}
