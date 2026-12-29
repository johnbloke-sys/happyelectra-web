<?php
/* Bezoekersteller van happyelectra.africa (besluit John 17-12-2026).
 * - Bewaart alleen dagtotalen: hoe vaak is een scherm geopend of een knop gebruikt, en welke taal en stad.
 * - Geen cookies, geen code per bezoeker. IP-adres en browsernaam worden hier niet gelezen en niet bewaard.
 * - Opslag buiten de webmap, naast de reservekopie uit /etc/happyelectra/wash-config.php.
 * - Lezen kan alleen met een leessleutel (voor de Google Sheet). Hier staat alleen de controlesom, nooit de sleutel zelf.
 */
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex');
date_default_timezone_set('Europe/Amsterdam');
const LEES_SOM = '37e178071dd4ef1c4aea9b1d34b14f97e7ba55bd17a7752357b8e18247b754a5';
const MAX_PER_MINUUT = 3000; // grens voor iedereen samen, tegen misbruik (geen grens per bezoeker, want dan is een IP-adres nodig)
const BEWAAR_DAGEN = 800;

$SCHERM = ['start' => 'Startscherm', 'look-around' => 'Rondkijken (Meer)', 'storytellers' => 'Waarom wij verhalen vertellen', 'film' => 'Introductiefilm (filmavond)', 'story-1min' => 'Ons verhaal in 1 minuut', 'story' => 'Ons verhaal in 8 minuten', 'earn' => 'Betaalde taken', 'festival' => 'Try-out Festival: Wat als we…?', 'relax' => 'Laat de buitenwereld even verdwijnen', 'about' => 'Leer John kennen', 'our-goal' => 'Ons doel nu', '3d' => 'Onze machines in 3D', 'all-details' => 'Alle details!', 'prices' => 'Prijslijst', 'faq' => 'Veelgestelde vragen', 'organisations' => 'Organisatie, school of fonds?', 'my-workspace' => 'Mijn werkplek', 'work-with-us' => 'Werk met ons', 'rules' => 'Spelregels', 'site-overview' => 'Overzicht van de site', 'whats-new' => 'Wat is er nieuw?', 'teaser' => 'Teaser', 'trailer' => 'Trailer', 'film-startscherm' => 'Wat als we…? (startscherm van de film)', '3d-pagina' => '3D-pagina', 'breekt-de-muur' => 'Spel Breek de muur', 'zonne-runner' => 'Spel Zonne-Runner', 'zonne-flipper' => 'Spel Zonne-Flipper', 'filehelden' => 'Spel Filehelden', 'i-am-data-collector' => 'Ik ben Data Collector', 'data-collector' => 'Ik wil Data Collector zijn', 'wash' => 'Kleren wassen met zonnestroom', 'cooking' => 'Goedkoper en lekker koken', 'enterprise' => 'Sociaal ondernemen', 'give' => 'Doneren of vrijwilligerswerk', 'build' => 'Meebouwen', 'give-nl' => 'Doneren of vrijwilligerswerk (Nederland)', 'african-nl' => 'Ik heb familie of vrienden in Afrika (Nederland)', 'build-nl' => 'Meebouwen (Nederland)', 'bedrijven' => 'Pagina voor bedrijven', 'kraam' => 'Eten verkopen: rekenpagina'];
$KNOP = json_decode(<<<'J'
{"lang-en": "Taal: Engels", "lang-es": "Taal: Spaans", "lang-fr": "Taal: Frans", "lang-nl": "Taal: Nederlands", "lang-su": "Taal: Susu", "lang-sw": "Taal: Swahili", "lang-tw": "Taal: Twi", "contactjump": "Contact (bovenaan)", "contact-whatsapp": "Contact: WhatsApp", "contact-mail": "Contact: e-mail", "contact-telegram": "Contact: Telegram", "th-light": "Licht scherm", "th-dark": "Donker scherm", "tourbtn": "Ons verhaal in 1 minuut", "story7btn": "Ons verhaal in 8 minuten", "r2werk": "Betaalde taken", "tryoutbtn": "Try-out Festival", "escapebtn": "Laat de buitenwereld even verdwijnen", "bouwspelbtn": "3D Bouwspel", "groovebtn": "Solar Beat", "bdmbtn": "Breek de muur", "sdrbtn": "Zonne-Runner", "kfkbtn": "Zonne-Flipper", "fhbtn": "Filehelden", "leefstijlbtn": "Leefstijl", "hardlopersbtn": "Hardlopers", "hl-trainer": "Hardlopers: trainerspagina", "hl-uitnodiging": "Hardlopers: uitnodiging geopend", "hl-deel": "Hardlopers: plaatje gedeeld", "hl-naar-site": "Hardlopers: door naar de site", "esc-name-save": "Bijnaam bewaren", "washbtn": "Ik wil kleren wassen met zonnestroom", "skbtn": "Tegen betaling tekenen in SketchUp", "advbtn": "Geef mij nu advies", "storybtn": "Ik wil mijn verhaal lezen", "sendmail": "Verstuur per e-mail", "foldall": "Alles openklappen", "worktoggle": "Mijn werkplek", "workverder": "Ga verder waar je was", "workcopy": "Kopieer code", "workmsg": "Stuur bericht met code", "workwipeyes": "Wis alles op deze telefoon", "kennisbtn": "Leer John kennen", "bb-doel": "Ons doel nu", "naardoel": "Ons doel nu (in Leer John kennen)", "heeftcode": "Ik heb al een code", "fase1go": "Ik ken een binnenplaats", "bb-3d": "Onze machines in 3D", "bb-prijs": "Prijslijst", "bb-faq": "Veelgestelde vragen", "bb-part": "Organisatie, school of fonds?", "bb-werk": "Werk met ons", "bb-spel": "Spelregels", "bb-kaart": "Overzicht van de site", "reset": "Begin opnieuw", "changelogbtn": "Wat is er nieuw?", "he-wf-fab": "Woord verbeteren", "btn-teaser": "Film: Teaser", "btn-trailer": "Film: Trailer", "btn-play": "Film: Mixen!", "btn-nerd-start": "Film: Nerd-versie", "skip-mix": "Film: uitleg overslaan, zelf mixen", "btn-again": "Film: opnieuw beleven", "easy-rain-btn": "Film: Zon / Regen", "btn-start": "Teaser of trailer: start", "btn-skip": "Teaser of trailer: overslaan", "btn-go-show": "Teaser of trailer: start het festival", "btn-go-test": "Teaser of trailer: 2 korte vragen", "btn-replay": "Teaser of trailer: nog een keer", "btn-slow": "Teaser of trailer: langzamer", "btn-join": "Teaser of trailer: ik wil meedoen!", "bs-replay": "3D Bouwspel: opnieuw bouwen", "bdm-play-btn": "Breek de muur: start", "kfk-launch-btn": "Zonne-Flipper: schiet", "sdr-tips-btn": "Zonne-Runner: tips", "stad-kumasi": "Stad gekozen: Kumasi", "verdienstad-kumasi": "Betaalde taken in: Kumasi", "stad-kitale": "Stad gekozen: Kitale", "verdienstad-kitale": "Betaalde taken in: Kitale", "stad-conakry": "Stad gekozen: Conakry", "verdienstad-conakry": "Betaalde taken in: Conakry", "stad-dakar": "Stad gekozen: Dakar", "verdienstad-dakar": "Betaalde taken in: Dakar", "stad-lagos": "Stad gekozen: Lagos", "verdienstad-lagos": "Betaalde taken in: Lagos", "stad-nairobi": "Stad gekozen: Nairobi", "verdienstad-nairobi": "Betaalde taken in: Nairobi", "stad-kampala": "Stad gekozen: Kampala", "verdienstad-kampala": "Betaalde taken in: Kampala", "stad-kigali": "Stad gekozen: Kigali", "verdienstad-kigali": "Betaalde taken in: Kigali", "rol-aanmeld": "Rol: Ik wil Data Collector zijn", "rol-wasvrouw": "Rol: Ik wil meer kleren wassen", "rol-wiewast": "Rol: Wie wast bij jullie?", "rol-mama_was": "Rol: Mama: wassen op onze binnenplaats", "rol-hh_charcoal": "Rol: Goedkoper en lekker koken", "rol-mama": "Rol: Mama van onze binnenplaats", "rol-helper": "Rol: Ik help de Mama met de telefoon", "rol-ondernemer": "Rol: Sociaal ondernemen", "rol-vakman": "Rol: Elektricien, monteur of bouwer", "rol-jong_gh": "Rol: Meebouwen", "rol-giver_gh": "Rol: Doneren of vrijwilligerswerk", "rol-scout": "Rol: Ik ben Data Collector", "rol-giver": "Rol: Doneren of vrijwilligerswerk (Nederland)", "rol-gh_nl": "Rol: Ik heb familie of vrienden in Afrika (Nederland)", "rol-jong_nl": "Rol: Meebouwen (Nederland)", "bd-zon": "Bedrijf: zonnewinkel of installateur", "bd-elek": "Bedrijf: elektricien", "bd-naai": "Bedrijf: winkel in naaimachines", "bd-org": "Bedrijf: school of organisatie", "bd-anders": "Bedrijf: anders", "bd-whatsapp": "Bedrijf: antwoord via WhatsApp", "bd-mail": "Bedrijf: antwoord via e-mail"}
J, true);
$STAD = ['kumasi' => 'Kumasi', 'kitale' => 'Kitale', 'conakry' => 'Conakry', 'dakar' => 'Dakar', 'lagos' => 'Lagos', 'nairobi' => 'Nairobi', 'kampala' => 'Kampala', 'kigali' => 'Kigali'];
$TAAL = ['nl' => 'Nederlands', 'en' => 'Engels', 'fr' => 'Frans', 'es' => 'Spaans', 'sw' => 'Swahili', 'tw' => 'Twi', 'su' => 'Susu'];
$SOORT = ['b' => 'Bezoek', 's' => 'Scherm', 'k' => 'Knop', 't' => 'Taal', 'p' => 'Stad', 'd' => 'Was dit duidelijk?', 'f' => 'Taakstap'];
$BEZOEK = ['site' => 'Site geopend', 'teaser' => 'Teaser los geopend', 'trailer' => 'Trailer los geopend', 'film-startscherm' => 'Film los geopend', '3d-pagina' => '3D-pagina los geopend', 'breekt-de-muur' => 'Breek de muur los geopend', 'zonne-runner' => 'Zonne-Runner los geopend', 'zonne-flipper' => 'Zonne-Flipper los geopend', 'filehelden' => 'Filehelden los geopend', 'bedrijven' => 'Pagina voor bedrijven geopend', 'kraam' => 'Eten verkopen geopend'];
$TAAKSTAP = ['open' => 'Taak geopend', 'aanmeld' => 'Aanmelding begonnen', 'start' => 'Vragenlijst begonnen', 'af' => 'Vragenlijst af', 'verstuurd' => 'Verstuurd'];
$TAAKCODE = ['aanmeld', 'DC-T0', 'DC-T0b', 'DC-T0m', 'DC-T1a', 'DC-T1b', 'DC-T1c', 'DC-T1d', 'DC-T2', 'DC-T2b', 'DC-T3', 'DC-T4', 'DC-T5a', 'DC-T5b', 'DC-T5c', 'DC-T5d', 'DC-T6', 'DC-T7', 'LANG-T1', 'LANG-T2', 'LANG-T3', 'LANG-T4', 'LANG-T5', 'LANG-T6', 'LANG-T7', 'LANG-T8'];

/* geeft de leesbare naam, of '' als we de naam niet kennen (dan tellen we niet) */
function he_naam($s, $k) {
  global $SCHERM, $KNOP, $STAD, $TAAL, $BEZOEK, $TAAKSTAP, $TAAKCODE;
  if ($s === 'b') return $BEZOEK[$k] ?? '';
  if ($s === 'k') return $KNOP[$k] ?? '';
  if ($s === 't') return $TAAL[$k] ?? '';
  if ($s === 'p') return $STAD[$k] ?? '';
  if ($s === 'd') return preg_match('#^h([1-9]|1[0-2])/(ja|nee)/(nl|en|fr|es|sw|tw|su)$#D', $k, $m) ? 'Alle details!, hoofdstuk ' . $m[1] . ', ' . $m[2] . ', ' . $TAAL[$m[3]] : ''; // 0.331: alleen een telling, geen tekst
  if ($s === 'f') {
    if (!preg_match('#^(open|aanmeld|start|af|verstuurd)/([A-Za-z0-9-]{2,12})/([a-z]{4,10})$#D', $k, $m)) return '';
    if (!in_array($m[2], $TAAKCODE, true)) return '';
    $st = $m[3] === 'onbekend' ? 'Onbekend' : ($STAD[$m[3]] ?? '');
    if ($st === '') return '';
    return $TAAKSTAP[$m[1]] . ' – ' . $m[2] . ' – ' . $st;
  }
  if ($s !== 's') return '';
  if (isset($SCHERM[$k])) return $SCHERM[$k];
  if (!preg_match('#^([a-z0-9-]{1,30})/([a-z0-9-]{1,30})$#', $k, $m)) return '';
  if ($m[1] === 'all-details' && preg_match('/^([1-9]|10|11)$/', $m[2])) return 'Alle details!, hoofdstuk ' . $m[2];
  if (isset($STAD[$m[2]], $SCHERM[$m[1]])) return $SCHERM[$m[1]] . ' – ' . $STAD[$m[2]];
  if (in_array($m[1] . '/' . $m[2], ['relax/lifestyle','relax/runners','relax/build-3d','relax/solar-beat','relax/break-wall','relax/solar-runner','relax/solar-flipper','relax/traffic-heroes','3d/press','3d/washer','3d/sewing-hub','3d/all-protector','3d/all-cooker-start','3d/all-cooker-premium','3d/sun-cooker','3d/suntap'], true)) return ($m[1] === '3d' ? '3D: ' : 'Spel: ') . str_replace('-', ' ', $m[2]);
  return '';
}
function he_map() {
  $cfg = '/etc/happyelectra/wash-config.php';
  if (is_readable($cfg)) {
    $BACKUP_FILE = '';
    require $cfg;
    if (!empty($BACKUP_FILE)) { $d = dirname($BACKUP_FILE); if (is_dir($d) && is_writable($d)) return $d; }
  }
  $d = sys_get_temp_dir() . '/he_teller';
  if (!is_dir($d)) @mkdir($d, 0700, true);
  return $d;
}
$file = he_map() . '/he_teller.json';
if (!isset($_SERVER['SCRIPT_FILENAME']) || realpath($_SERVER['SCRIPT_FILENAME']) !== __FILE__) return;

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
  $raw = file_get_contents('php://input', false, null, 0, 8001);
  $in = ($raw !== false && strlen($raw) <= 8000) ? json_decode($raw, true) : null;
  if (!is_array($in) || !isset($in['t']) || !is_array($in['t'])) { http_response_code(400); exit; }
  $goed = [];
  foreach (array_slice($in['t'], 0, 40) as $r) {
    if (!is_array($r) || count($r) !== 2 || !is_string($r[0] ?? null) || !is_string($r[1] ?? null)) continue;
    if (he_naam($r[0], $r[1]) !== '') $goed[] = $r[0] . ':' . $r[1];
  }
  http_response_code(204);
  register_shutdown_function(function () { // 0.305: rondje voor de seintjes van John, hooguit één keer per uur
    if (!is_file(__DIR__ . '/alarm.php')) return; if (function_exists('fastcgi_finish_request')) fastcgi_finish_request();
    require_once __DIR__ . '/alarm.php'; he_alarm_ronde();
  });
  if (!$goed) exit;
  $fp = @fopen($file, 'c+'); if (!$fp) exit;
  flock($fp, LOCK_EX);
  $db = json_decode(stream_get_contents($fp) ?: '{}', true); if (!is_array($db)) $db = [];
  $min = intdiv(time(), 60);
  if (($db['m'][0] ?? 0) !== $min) $db['m'] = [$min, 0];
  if ($db['m'][1] < MAX_PER_MINUUT) {
    $db['m'][1] += count($goed);
    $dag = date('Y-m-d');
    foreach ($goed as $g) $db['d'][$dag][$g] = ($db['d'][$dag][$g] ?? 0) + 1;
    if (count($db['d']) > BEWAAR_DAGEN) { ksort($db['d']); $db['d'] = array_slice($db['d'], -BEWAAR_DAGEN, null, true); }
    $uit = json_encode($db); 
    ftruncate($fp, 0); rewind($fp); fwrite($fp, $uit); fflush($fp);
  }
  flock($fp, LOCK_UN); fclose($fp);
  exit;
}

$sl = isset($_GET['sleutel']) && is_string($_GET['sleutel']) ? $_GET['sleutel'] : '';
if (!hash_equals(LEES_SOM, hash('sha256', $sl))) { http_response_code(403); header('Content-Type: text/plain; charset=utf-8'); echo 'Geen toegang'; exit; }
$db = json_decode((string)@file_get_contents($file) ?: '{}', true);
$grens = date('Y-m-d', time() - 62 * 86400); $som = [];
foreach (($db['d'] ?? []) as $dag => $rij) {
  $d = $dag < $grens ? substr($dag, 0, 7) . '-01' : $dag; // ouder dan 2 maanden: samengeteld per maand
  foreach ($rij as $g => $n) { $nm = he_naam($g[0], substr($g, 2)); if ($nm !== '') $som[$d][$SOORT[$g[0]]][$nm] = ($som[$d][$SOORT[$g[0]]][$nm] ?? 0) + (int)$n; }
}
krsort($som);
header('Content-Type: text/csv; charset=utf-8');
$o = fopen('php://output', 'w');
fputcsv($o, ['Datum', 'Soort', 'Naam', 'Aantal'], ',', '"', '');
foreach ($som as $d => $a) foreach ($a as $s => $b) foreach ($b as $nm => $n) fputcsv($o, [$d, $s, $nm, $n], ',', '"', '');
