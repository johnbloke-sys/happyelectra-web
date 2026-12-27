<?php
/* Scorebord voor hardlopers (happyelectra.africa/runners/). Sessie B, 22-12-2026.
 * - Structuur van John: week van maandag t/m zondag, 5 onderdelen, samen hooguit 100 punten,
 *   verdeling per week volgens de maanfase, correctie voor leeftijd en geslacht.
 * - Elke telefoon heeft een eigen willekeurige sleutel; de server bewaart alleen een hash daarvan.
 * - Iedereen ziet: bijnaam, land, stad (als de loper die invult) en de loopjes van de week.
 *   Geslacht en leeftijdsgroep zijn vrijwillig, alleen voor de som, en gaan nooit terug naar bezoekers.
 * - Een loper wist zelf een loopje of alles. Na 60 dagen verdwijnen loopjes en stille lopers vanzelf.
 * - Groepjes van hooguit 22 lopers, steeds voor een hele week. Eerst iedereen door elkaar; bij veel lopers
 *   zoveel mogelijk een stad in Nederland samen met een stad in Afrika.
 * - Meldingen ('klopt dit niet?') en heel verre loopjes gaan naar het dashboard van John (wash/beheer.php).
 * - Een loper kan aangeven dat hij zijn sporthorloge of app wil koppelen. Alleen John ziet dat, als aantal per merk.
 * - Trainers (0.309): een eigen groep met een geheime trainerssleutel (alleen de hash staat hier) en een uitnodigingscode.
 *   Een trainer voegt lopers zonder telefoon toe met een bijnaam en vult een training voor de hele groep in.
 *   Besloten groep: alleen wie de link heeft, ziet het bord. Open groep: staat ook in de lijst op het scorebord.
 * - Opslag buiten de webmap, in een eigen bestand: he_runners.json. Los van scores.php.
 * - Geen sleutels of geheimen in dit bestand. Werkt zonder mbstring.
 * - Leeftijd (0.316, besluit John 22-12): meedoen vanaf 15 jaar. 15, 16 en 17 jaar alleen met toestemming van een ouder of voogd (lf 1).
 *   We bewaren alleen dat er ja is gezegd (jo = dag). Op het bord voor iedereen en op plaatjes staan zij zonder bijnaam en stad.
 *   Weten we de leeftijd nog niet, dan geldt dezelfde bescherming.
 * - Overnemen (0.316): een loper zonder telefoon wordt alleen overgenomen met een eenmalige code van de trainer. Alleen de hash staat hier.
 * Controle in de browser: /wash/runners.php?controle=1
 */
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

require_once __DIR__ . '/maan.php'; // €10 per nieuwe maan (0.322)
const HR_DAGEN = 60;         // bewaartijd
const HR_MAXLOPERS = 5000;
const HR_MAXKM = 100;        // per loopje en per dag
const HR_MAXPERDAG = 4;      // loopjes per dag
const HR_MAXHOOG = 5000;     // hoogtemeters per loopje
const HR_HOOGPERKM = 250;    // steiler dan dit kan niet
const HR_GROEP = 22;         // lopers per groepje
const HR_MELDKM = 42.5;      // verder dan dit: John krijgt een seintje
const HR_MELDDAG = 60;
const HR_MAXGROEPEN = 1000;   // trainersgroepen
const HR_MAXLEDEN = 150;      // lopers in één trainersgroep
const HR_CODEDAGEN = 7;       // zo lang werkt een overnamecode, en zo lang kan de trainer terugdraaien
const HR_CODEFOUT = 5;         // foute pogingen, dan vervalt de code
const HR_HORLOGE = ['strava', 'garmin', 'samsung', 'apple', 'huawei', 'anders'];
$BLOCK = ['fuck', 'shit', 'kut', 'hoer', 'nigger', 'nigga', 'kanker', 'putain', 'merde', 'connard', 'pute'];
$LANDEN = explode(' ', 'NL DZ AO BJ BW BF BI CV CM CF TD KM CG CD CI DJ EG GQ ER SZ ET GA GM GH GN GW KE LS LR LY MG MW ML MR MU MA MZ NA NE NG RW ST SN SC SL SO ZA SS SD TZ TG TN UG ZM ZW');

// Correctie uit Johns werkboek (kolom % WR), gedeeld door 100. Volgorde: 15-19, 20-24, ... , 90+
$FAC = [
  'm' => [1.013889, 1.0, 1.029040, 1.025253, 1.047348, 1.053030, 1.121843, 1.138889, 1.199495, 1.242424, 1.308081, 1.422348, 1.521465, 1.627525, 2.003157, 2.723485],
  'v' => [1.178662, 1.107323, 1.148990, 1.122475, 1.172348, 1.226641, 1.267677, 1.296717, 1.373737, 1.390783, 1.534091, 1.672348, 1.875631, 2.056187, 2.267045, 2.267045],
];
// Punten per onderdeel: km, soorten lopen, hoogtemeters, sprints, oefeningen
$WEEG = [[25, 30, 15, 10, 20], [40, 20, 15, 10, 15], [25, 30, 10, 20, 15], [20, 45, 10, 15, 10]];

$SEIN = []; // seintjes voor John, pas nadat de loper antwoord heeft
register_shutdown_function(function () {
  global $SEIN; if (!$SEIN || !is_file(__DIR__ . '/alarm.php')) return;
  if (function_exists('fastcgi_finish_request')) fastcgi_finish_request();
  require_once __DIR__ . '/alarm.php'; foreach ($SEIN as $k => $t) he_alarm($k, $t);
});
function hr_misbruik($soort) {
  global $SEIN; $SEIN['druk'] = 'Bij de hardlopers komen te veel verzoeken binnen. De rest wordt tegengehouden.'; // alleen tijd en soort, geen adres; voor het dashboard
  $f = hr_dir() . '/he_misbruik.txt'; if (@filesize($f) > 200000) @unlink($f);
  @file_put_contents($f, time() . ' ' . $soort . "\n", FILE_APPEND | LOCK_EX);
}
function hr_uit($a, $code = 200) { http_response_code($code); echo json_encode($a, JSON_UNESCAPED_UNICODE); exit; }
function hr_dir() {
  $cfg = '/etc/happyelectra/wash-config.php';
  if (is_readable($cfg)) {
    $BACKUP_FILE = '';
    require $cfg; // gebruikt alleen $BACKUP_FILE (de map); niets wordt getoond
    if (!empty($BACKUP_FILE)) { $d = dirname($BACKUP_FILE); if (is_dir($d) && is_writable($d)) return $d; }
  }
  $d = sys_get_temp_dir() . '/he_runners';
  if (!is_dir($d)) @mkdir($d, 0700, true);
  return $d;
}
function hr_dag($s) { // 'jjjj-mm-dd' naar dagnummer, of null
  if (!is_string($s) || !preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $s, $m) || !checkdate((int)$m[2], (int)$m[3], (int)$m[1])) return null;
  return (int)floor(gmmktime(0, 0, 0, (int)$m[2], (int)$m[3], (int)$m[1]) / 86400);
}
const HR_MAANDWEEG = [28, 31, 12, 14, 15]; // stand per maand: het gemiddelde van de vier maanfasen, samen 100
function hr_maandstart($d, $terug = 0) { return (int)floor(gmmktime(0, 0, 0, (int)gmdate('n', $d * 86400) - $terug, 1, (int)gmdate('Y', $d * 86400)) / 86400); }
function hr_datum($n) { return gmdate('Y-m-d', $n * 86400); }
function hr_maandag($n) { return $n - (($n + 3) % 7); } // 1-1-1970 was een donderdag

/* Maanfase: het laatste maanmoment (nieuwe maan, eerste kwartier, volle maan, laatste kwartier) geldt vanaf de dag erna.
   De fase met de meeste dagen in de week telt, net als in Johns tabblad Moon. */
function hr_maanmoment($k) {
  $T = $k / 1236.85; $r = M_PI / 180;
  $J = 2451550.09766 + 29.530588861 * $k + 0.00015437 * $T * $T;
  $M = (2.5534 + 29.1053567 * $k) * $r; $P = (201.5643 + 385.81693528 * $k) * $r; $F = (160.7108 + 390.67050284 * $k) * $r;
  $q = ((int)round($k * 4) % 4 + 4) % 4;
  if ($q % 2 === 0) $J += -0.4072 * sin($P) + 0.1722 * sin($M) + 0.0161 * sin(2 * $P) + 0.0104 * sin(2 * $F);
  else $J += -0.628 * sin($P) + 0.172 * sin($M) - 0.0118 * sin($P + $M) + 0.0086 * sin(2 * $P) + 0.008 * sin(2 * $F) + ($q === 1 ? 0.0031 : -0.0031);
  return (int)floor($J - 2440587.5);
}
function hr_fase($ma) {
  $t = [0, 0, 0, 0]; $b = (int)floor(($ma - 10962) / 29.530588861 * 4) - 3;
  for ($d = $ma; $d < $ma + 7; $d++) {
    $f = 0;
    for ($i = $b; $i < $b + 9; $i++) if (hr_maanmoment($i / 4) < $d) $f = (($i % 4) + 4) % 4;
    $t[$f]++;
  }
  return array_search(max($t), $t, true);
}
function hr_soort($km, $t) { // zes soorten uit Johns structuur, en wandelen als zevende (0.408, besluit John 27-12)
  if ($t === 'w') return 6;
  if ($t === 'i') return 5;
  if ($t === 't') return 4;
  if ($t === 's' && $km > 9) return 3;
  return $km <= 5 ? 0 : ($km < 10 ? 1 : 2);
}
function hr_bord($p, $ma, $vandaag, $ik, $ac = -1, $len = 7, $dicht = 1) { // $dicht: 0 = eigen groep, 1 = jonge lopers zonder bijnaam, 2 = plaatje, ook jezelf
  // $len > 7: een hele maand, met blokken van 7 dagen; // $ac: weekdoel dat de trainer koos, of -1 voor de maan
  global $FAC, $WEEG;
  $f = $ac >= 0 ? $ac : hr_fase($ma); $w = $len > 7 ? HR_MAANDWEEG : $WEEG[$f]; $rows = [];
  foreach ($p as $key => $u) {
    if ($len === 7 && isset($u['uit']) && $u['uit'] === $ma) continue; // door John apart gezet voor deze week
    $d = array_fill(0, $len > 7 ? (int)ceil($len / 7) : 7, 0); $v = [0, 0, 0, 0, 0]; $s = [0, 0, 0, 0, 0, 0, 0]; $n = 0; $gis = 0; $wk = 0;
    foreach ($u['r'] as $r) {
      if ($r['d'] === $vandaag - 1) $gis += $r['k'];
      if ($r['d'] < $ma || $r['d'] >= $ma + $len || (isset($u['uit']) && hr_maandag($r['d']) === $u['uit'])) continue;
      $n++; $d[$len > 7 ? intdiv($r['d'] - $ma, 7) : $r['d'] - $ma] += $r['k']; $v[0] += $r['k']; if ($r['t'] === 'w') $wk += $r['k']; $v[2] += $r['m'];
      $v[3] += $r['x'] & 1; $v[4] += ($r['x'] >> 1) & 1; $s[hr_soort($r['k'], $r['t'])]++;
    }
    if (!$n) continue;
    $q = 0; foreach ($s as $c) $q += ($c / $n) * ($c / $n);
    $v[1] = min(10, 10 / (6 * $q));
    $fac = (isset($FAC[$u['g']]) && $u['a'] >= 0) ? $FAC[$u['g']][$u['a']] : 1;
    $jg = $dicht && hr_jong($u) && ($dicht === 2 || (string)$key !== $ik); if ($jg) { $u['n'] = ''; $u['ci'] = ''; }
    $rows[] = ($jg ? ['jg' => 1] : []) + ($wk > 0 ? ['wk' => round($wk, 1)] : []) + ['key' => (string)$key, 'id' => hr_pub($key), 'n' => $u['n'], 'c' => $u['c'], 'ci' => $u['ci'], 'y' => round($gis, 1),
      'd' => array_map(function ($x) { return round($x, 1); }, $d), 'v' => $v, 'z' => array_map(function ($x) use ($fac) { return round($x * $fac, 6); }, $v), 'p' => [0, 0, 0, 0, 0], 't' => 0];
  }
  for ($i = 0; $i < 5; $i++) {
    $z = array_column(array_column($rows, 'z'), $i); rsort($z); $rang = [];
    foreach ($z as $j => $x) { $x = (string)$x; if (!isset($rang[$x])) $rang[$x] = $j + 1; }
    foreach ($rows as &$r) if ($r['v'][$i] > 0) { $r['p'][$i] = max(1, $w[$i] + 1 - $rang[(string)$r['z'][$i]]); $r['t'] += $r['p'][$i]; }
    unset($r);
  }
  usort($rows, function ($a, $b) { return ($b['t'] <=> $a['t']) ?: ($b['v'][0] <=> $a['v'][0]) ?: strcmp($a['key'], $b['key']); });
  $n = count($rows); $half = (int)ceil($n / 2); $km = 0; $land = []; $gem = [[0, 0, 0, 0, 0], [0, 0, 0, 0, 0]]; $out = []; $mijn = null; $rang = 0;
  foreach ($rows as $i => $r) {
    $km += $r['v'][0]; $land[$r['c']] = 1; $g = $i < $half ? 0 : 1;
    for ($j = 0; $j < 5; $j++) $gem[$g][$j] += $r['v'][$j] / ($g ? $n - $half : $half);
    if ($i === 0 || $r['t'] < $rows[$i - 1]['t']) $rang = $i + 1;
    $r['v'][0] = round($r['v'][0], 1); $r['v'][1] = round($r['v'][1], 1);
    $me = $r['key'] === $ik; unset($r['key'], $r['z']); $r['r'] = $rang; $r['h'] = $g; $r['me'] = $me;
    if ($me) $mijn = $r;
    $out[] = $r;
  }
  foreach ($gem as &$g) $g = array_map(function ($x) { return round($x, 1); }, $g); unset($g);
  return ['ok' => true, 'week' => hr_datum($ma), 'fase' => $f, 'w' => $w, 'n' => $n, 'km' => round($km, 1), 'landen' => count($land), 'rows' => $out, 'mijn' => $mijn, 'gem' => $gem];
}

function hr_pub($key) { return substr(hash('sha256', 'he-pub|' . $key), 0, 12); } // openbaar nummer, niet terug te rekenen naar de sleutel
/* Groepje kiezen bij het eerste loopje van de week; daarna blijft het de hele week zo. */
function hr_groep(&$db, $ma, $key, $pre = 'w', $vorige = 0) {
  $na = isset($db['p'][$key]['gt']) ? '_' . $db['p'][$key]['gt'] : ''; $wk = $pre . $ma . $na; if (isset($db['g'][$wk][$key])) return;
  $n = []; $kant = []; $stad = []; $u = $db['p'][$key]; $nl = $u['c'] === 'NL' ? 1 : 0; $mijn = strtolower($u['ci']);
  foreach (isset($db['g'][$wk]) ? $db['g'][$wk] : [] as $k => $g) {
    if (!isset($db['p'][$k])) continue;
    $o = $db['p'][$k]; $s = $o['c'] === 'NL' ? 1 : 0; $n[$g] = (isset($n[$g]) ? $n[$g] : 0) + 1;
    $kant[$g][$s] = (isset($kant[$g][$s]) ? $kant[$g][$s] : 0) + 1; if ($o['ci'] !== '') $stad[$g][$s][strtolower($o['ci'])] = 1;
  }
  $vk = $pre . ($vorige ?: $ma - 7) . $na; $vorig = isset($db['g'][$vk]) ? count($db['g'][$vk]) : 0;
  $open = max(1, $n ? max(array_keys($n)) : 1, (int)ceil($vorig / HR_GROEP)); $best = 0; $top = -1e9;
  for ($g = 1; $g <= $open; $g++) {
    $x = isset($n[$g]) ? $n[$g] : 0; if ($x >= HR_GROEP) continue;
    $p = $x / HR_GROEP;
    if ($mijn !== '' && isset($stad[$g][$nl][$mijn])) $p += 40; // eigen stad bij elkaar
    elseif (!empty($stad[$g][$nl])) $p -= 5;
    if ((isset($kant[$g][$nl]) ? $kant[$g][$nl] : 0) >= HR_GROEP / 2) $p -= 60; // plek houden voor de andere kant
    if ($p > $top) { $top = $p; $best = $g; }
  }
  $db['g'][$wk][$key] = $best ?: $open + 1;
}
/* ---------- trainersgroepen ---------- */
function hr_code($n) { $a = 'abcdefghijkmnpqrstuvwxyz23456789'; $r = ''; for ($i = 0; $i < $n; $i++) $r .= $a[random_int(0, 31)]; return $r; }
function hr_team($db, $veld, $v) { // zoek een groep op uitnodigingscode (j), openbaar nummer (id) of trainerssleutel (tk)
  if (!is_string($v) || !preg_match('/^[a-z0-9]{8,40}$/D', $v)) return '';
  if ($veld === 'id') return isset($db['t'][$v]) ? $v : '';
  if ($veld === 'tk') $v = hash('sha256', 'he-trainer|' . $v);
  foreach ($db['t'] as $id => $t) if (hash_equals($t[$veld], $v)) return (string)$id;
  return '';
}
function hr_lid($db, $tid, $pub) { foreach ($db['p'] as $k => $u) if (isset($u['gt']) && $u['gt'] === $tid && hr_pub($k) === $pub) return (string)$k; return ''; }
function hr_losuit(&$db, $k) { foreach ($db['g'] as $w => $x) unset($db['g'][$w][$k]); } // uit alle groepjes
function hr_plaats(&$db, $k) { hr_losuit($db, $k); $w = []; foreach ($db['p'][$k]['r'] as $r) $w[hr_maandag($r['d'])] = 1; $grens = hr_maandag((int)floor(time() / 86400)) - 7; foreach ($w as $m => $x) if ($m >= $grens) hr_groep($db, $m, $k); }
function hr_teamweg(&$db, $tid) {
  foreach ($db['p'] as $k => $u) if (isset($u['gt']) && $u['gt'] === $tid) { if (!empty($u['los'])) { hr_losuit($db, $k); unset($db['p'][$k]); } else { unset($db['p'][$k]['gt']); hr_plaats($db, $k); } }
  unset($db['t'][$tid]);
}
function hr_jong($u) { return isset($u['lf']) ? $u['lf'] === 1 : !(isset($u['a']) && $u['a'] > 0); } // onbekend telt als jong
function hr_klein($s) { return strtolower(trim((string)$s)); }
function hr_verborgen($db, $tid, $n) { // naam die John in deze groep verborgen heeft
  foreach (isset($db['t'][$tid]['nb']) ? $db['t'][$tid]['nb'] : [] as $x) if (hr_klein($x) === hr_klein($n)) return true;
  foreach ($db['p'] as $u) if (isset($u['gt'], $u['nb']) && $u['gt'] === $tid && hr_klein($u['nb']) === hr_klein($n)) return true;
  return false;
}
function hr_codehash($zout, $code) { return hash('sha256', 'he-code|' . $zout . '|' . $code); }
function hr_codeaan($u) { return !empty($u['los']) && isset($u['cd']) && $u['cd']['t'] > time() - HR_CODEDAGEN * 86400 && $u['cd']['f'] < HR_CODEFOUT; }
function hr_codezoek(&$db, $tid, $code) { // de loper bij deze code, of ''. Een foute poging telt bij elke open code van de groep.
  $open = []; foreach ($db['p'] as $k => $u) if (isset($u['gt']) && $u['gt'] === $tid && hr_codeaan($u)) $open[] = (string)$k;
  if (is_string($code) && preg_match('/^\d{6}$/D', $code)) foreach ($open as $k) if (hash_equals($db['p'][$k]['cd']['h'], hr_codehash($db['p'][$k]['cd']['z'], $code))) return $k;
  foreach ($open as $k) $db['p'][$k]['cd']['f']++;
  return '';
}
function hr_tzie($db, $tid, $vandaag) { // wat de trainer ziet
  $t = $db['t'][$tid]; $ma = hr_maandag($vandaag); $l = [];
  foreach ($db['p'] as $k => $u) { if (!isset($u['gt']) || $u['gt'] !== $tid) continue;
    $nu = 0; $vor = 0; $n = 0; $lst = null; $rs = [];
    foreach ($u['r'] as $r) { if ($r['d'] >= $ma) { $nu += $r['k']; $n++; } elseif ($r['d'] >= $ma - 7) $vor += $r['k']; if ($lst === null || $r['d'] > $lst) $lst = $r['d'];
      if ($r['d'] >= $ma - 7) $rs[] = [$r['i'], hr_datum($r['d']), $r['k'], $r['m'], $r['t'], $r['x'], empty($r['tr']) ? 0 : 1]; }
    usort($rs, function ($a, $b) { return strcmp($b[1], $a[1]); });
    $l[] = ['id' => hr_pub($k), 'n' => $u['n'], 'los' => empty($u['los']) ? 0 : 1, 'nu' => round($nu, 1), 'vor' => round($vor, 1), 'x' => $n, 'lst' => $lst === null ? '' : hr_datum($lst), 'r' => $rs]
      + (empty($u['los']) ? [] : ['lf' => isset($u['lf']) ? $u['lf'] : 0, 'cd' => hr_codeaan($u) ? gmdate('Y-m-d', $u['cd']['t'] + HR_CODEDAGEN * 86400) : ''])
      + (isset($u['ov']) && empty($u['los']) ? ['ov' => hr_datum($u['ov']), 'tg' => isset($t['ov'][$k]) ? 1 : 0] : []); }
  usort($l, function ($a, $b) { return strcasecmp($a['n'], $b['n']); });
  return ['ok' => true, 'groep' => ['n' => $t['n'], 'c' => $t['c'], 'ci' => $t['ci'], 'open' => $t['open'], 'ac' => $t['ac'], 'j' => $t['j'], 'id' => $tid], 'week' => hr_datum($ma), 'fase' => hr_fase($ma), 'leden' => $l];
}
function hr_meld(&$db, $key, $ma, $reden, $door) {
  $pub = hr_pub($key);
  foreach ($db['m'] as $m) if ($m['p'] === $pub && $m['w'] === $ma && $m['door'] === $door && $m['r'] === $reden) return; // één keer is genoeg
  $GLOBALS['SEIN']['melding'] = 'Er is een nieuwe melding bij de hardlopers.';
  $db['m'][] = ['i' => bin2hex(random_bytes(6)), 't' => time(), 'w' => $ma, 'p' => $pub, 'k' => $key, 'r' => $reden, 'door' => $door, 's' => 0];
  if (count($db['m']) > 500) $db['m'] = array_slice($db['m'], -500);
}

/* Tekst schoonmaken zonder mbstring. Cijferreeksen (telefoon), @ en webadressen worden geweigerd. */
function hr_tekst($s, $max, $BLOCK, $stad = false) {
  if (!is_string($s) || strlen($s) > 400 || !preg_match('//u', $s)) return '';
  $s = preg_replace('/[\p{C}<>"`\\\\]/u', '', $s);
  $s = trim(preg_replace('/\s+/u', ' ', (string)$s));
  if (!preg_match('/^.{1,' . $max . '}/us', $s, $m)) return '';
  $s = trim($m[0]);
  if (!preg_match('/\p{L}/u', $s) || preg_match('/@|www\.|https?:|\.(com|nl|org|net|africa)\b/iu', $s)) return '';
  if (preg_match_all('/\p{N}/u', $s) >= ($stad ? 1 : 5)) return '';
  foreach ($BLOCK as $w) if (preg_match('/(^|[^\p{L}])' . preg_quote($w, '/') . '([^\p{L}]|$)/iu', $s)) return '';
  return $s;
}
function hr_rem($naam, $max, $sec) { // hooguit $max keer per $sec seconden
  $d = sys_get_temp_dir() . '/he_runners_rl'; if (!is_dir($d)) @mkdir($d, 0700, true);
  if (mt_rand(1, 200) === 1) foreach ((array)glob($d . '/*.txt') as $o) if (@filemtime($o) < time() - 7200) @unlink($o);
  $f = @fopen($d . '/' . hash('sha256', $naam) . '.txt', 'c+'); if (!$f) return true;
  flock($f, LOCK_EX); $nu = time(); $st = [];
  foreach (explode("\n", (string)stream_get_contents($f)) as $t) if ($t !== '' && $nu - (int)$t < $sec) $st[] = (int)$t;
  $ok = count($st) < $max; if ($ok) $st[] = $nu;
  ftruncate($f, 0); rewind($f); fwrite($f, implode("\n", $st)); flock($f, LOCK_UN); fclose($f);
  return $ok;
}
function hr_ip() {
  $ip = isset($_SERVER['REMOTE_ADDR']) ? (string)$_SERVER['REMOTE_ADDR'] : 'onbekend';
  if (preg_match('/^(10\.|127\.|192\.168\.|172\.(1[6-9]|2\d|3[01])\.|::1$|f[cd])/i', $ip) && !empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
    $x = array_map('trim', explode(',', (string)$_SERVER['HTTP_X_FORWARDED_FOR'])); $ip = (string)end($x);
  }
  return $ip;
}
function hr_schrijf($file, $db) { // eerst een kopie, dan wisselen: nooit een half bestand
  $js = json_encode($db, JSON_UNESCAPED_UNICODE); if ($js === false) return false;
  $tmp = $file . '.nieuw';
  if (@file_put_contents($tmp, $js) !== strlen($js)) { @unlink($tmp); return false; }
  @chmod($tmp, 0600);
  return @rename($tmp, $file);
}

$dir = hr_dir(); $file = $dir . '/he_runners.json';

if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['controle'])) {
  $t = $dir . '/he_runners.test'; $schrijf = @file_put_contents($t, 'x') === 1 && @rename($t, $t . '2'); @unlink($t); @unlink($t . '2');
  $lees = !file_exists($file) || is_array(json_decode((string)@file_get_contents($file), true));
  hr_uit(['ok' => $schrijf && $lees, 'opslag_schrijfbaar' => $schrijf, 'opslag_leesbaar' => $lees,
    'blijvend' => strpos($dir, sys_get_temp_dir()) !== 0, 'letters_goed' => hr_tekst('Zoë Ɛsi', 20, []) === 'Zoë Ɛsi', 'maanfase' => hr_fase(hr_maandag((int)floor(time() / 86400)))]);
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') hr_uit(['ok' => false], 405);
$raw = file_get_contents('php://input', false, null, 0, 24001);
if ($raw === false || strlen($raw) > 24000) hr_uit(['ok' => false], 413);
$in = json_decode($raw, true);
if (!is_array($in) || !isset($in['sec']) || !is_string($in['sec']) || !preg_match('/^[A-Za-z0-9]{20,40}$/D', $in['sec'])) hr_uit(['ok' => false], 400);
$key = 'k' . substr(hash('sha256', 'he-runners|' . $in['sec']), 0, 24);
$act = isset($in['act']) && is_string($in['act']) ? $in['act'] : '';
if (!in_array($act, ['bord', 'opslaan', 'wis', 'meld', 'team', 'maan'], true)) hr_uit(['ok' => false], 400);
// Per telefoon streng, per internetadres ruim: in veel landen delen veel telefoons één adres.
$wat = ($act === 'team' || $act === 'maan') && isset($in['wat']) && is_string($in['wat']) ? $in['wat'] : ''; $lees = $act === 'bord' || $wat === 'zie' || $wat === 'kijk';
if (!hr_rem('k|' . $key . '|' . ($lees ? 'b' : 's'), $lees ? 120 : 60, 600) || !hr_rem('i|' . hr_ip(), 1200, 600)) { hr_misbruik('hardlopers'); hr_uit(['ok' => false, 'fout' => 'druk'], 429); }

$nu = (int)floor(time() / 86400);
$vandaag = hr_dag(isset($in['vandaag']) ? $in['vandaag'] : null);
if ($vandaag === null || abs($vandaag - $nu) > 1) $vandaag = $nu; // datum van de loper, hooguit één dag anders

$lock = @fopen($dir . '/he_runners.lock', 'c');
if (!$lock || !flock($lock, LOCK_EX)) hr_uit(['ok' => false, 'fout' => 'opslag'], 503);
$cur = file_exists($file) ? @file_get_contents($file) : '';
$db = $cur === '' ? ['v' => 1, 'p' => []] : json_decode((string)$cur, true);
if ($cur === false || !is_array($db) || !isset($db['p']) || !is_array($db['p'])) hr_uit(['ok' => false, 'fout' => 'opslag'], 503); // nooit een kapot bestand overschrijven

foreach (['g', 'm', 'blok', 't'] as $x) if (!isset($db[$x]) || !is_array($db[$x])) $db[$x] = [];
$wijzig = false; $nee = []; $deze = hr_maandag($vandaag);
foreach (array_keys($db['g']) as $w) if ((int)substr($w, 1) < ($w[0] === 'n' ? $nu - 70 : hr_maandag($nu) - 14)) { unset($db['g'][$w]); $wijzig = true; }
foreach ($db['m'] as $i => $m) if ($m['t'] < time() - HR_DAGEN * 86400) { unset($db['m'][$i]); $wijzig = true; }
$db['m'] = array_values($db['m']);
foreach ($db['p'] as $k => $u) { // bewaartijd
  $r = array_values(array_filter($u['r'], function ($x) use ($nu) { return $x['d'] > $nu - HR_DAGEN; }));
  if (!$r && $u['s'] <= $nu - HR_DAGEN) { unset($db['p'][$k]); $wijzig = true; }
  elseif (count($r) !== count($u['r'])) { $db['p'][$k]['r'] = $r; $wijzig = true; }
}
foreach ($db['t'] as $id => $t) foreach (isset($t['ov']) ? $t['ov'] : [] as $k => $o) if ($o['t'] <= time() - HR_CODEDAGEN * 86400) { unset($db['t'][$id]['ov'][$k]); $wijzig = true; } // reservekopie van een overname
foreach ($db['t'] as $id => $t) if ($t['s'] < $nu - 120) { hr_teamweg($db, (string)$id); $wijzig = true; } // stille groepen verdwijnen na 120 dagen
if (hm_ronde($db, hm_vandaag())) $wijzig = true;
if ($act === 'wis') {
  foreach ($db['maan']['r'] as $q => $x) unset($db['maan']['r'][$q]['s'][$key]);
  foreach ($db['t'] as $id => $t) unset($db['t'][$id]['ov'][$key]);
  unset($db['p'][$key]); foreach ($db['g'] as $w => $x) unset($db['g'][$w][$key]);
  $db['m'] = array_values(array_filter($db['m'], function ($m) use ($key) { return $m['k'] !== $key; })); $wijzig = true;
}
if ($act === 'meld') {
  $id = isset($in['id']) && is_string($in['id']) ? $in['id'] : ''; $doel = null;
  foreach ($db['p'] as $k => $u) if (hr_pub($k) === $id) { $doel = (string)$k; break; }
  if ($doel === null || $doel === $key) hr_uit(['ok' => false, 'fout' => 'weg'], 404);
  if (!hr_rem('m|' . $key, 10, 3600) || !hr_rem('mi|' . hr_ip(), 60, 3600)) { hr_misbruik('meldingen'); hr_uit(['ok' => false, 'fout' => 'druk'], 429); }
  $rd = isset($in['reden']) && in_array($in['reden'], ['km', 'hoog', 'naam', 'anders'], true) ? $in['reden'] : 'anders';
  hr_meld($db, $doel, $deze - (isset($in['vorige']) && $in['vorige'] === true ? 7 : 0), $rd, hr_pub($key)); $wijzig = true;
}
if ($act === 'maan') { // €10 per nieuwe maan
  if ($wat !== 'zie' && !hr_rem('w|' . $key, 30, 3600)) hr_uit(['ok' => false, 'fout' => 'druk'], 429);
  $tid = isset($in['tk']) ? hr_team($db, 'tk', $in['tk']) : ''; $a = null;
  if ($wat !== 'zie') { list($a, $c, $x) = hm_doe($db, $wat, $in, $key, $tid, hm_vandaag(), function ($t) use ($BLOCK) { return hr_tekst($t, HM_ZIN, $BLOCK); }); if ($x) $wijzig = true; }
  if ($wijzig && !hr_schrijf($file, $db)) hr_uit(['ok' => false, 'fout' => 'opslag'], 503);
  if ($a !== null) hr_uit($a, $c); hr_uit(hm_zie($db, $key, $tid, hm_vandaag()));
}
if ($act === 'team') {
  $uit = null; $tid = '';
  if ($wat === 'maak') {
    if (!hr_rem('t|' . $key, 5, 86400) || !hr_rem('ti|' . hr_ip(), 20, 86400)) hr_uit(['ok' => false, 'fout' => 'druk'], 429);
    $tk = isset($in['tk']) && is_string($in['tk']) && preg_match('/^[a-z0-9]{32}$/D', $in['tk']) ? $in['tk'] : ''; if ($tk === '') hr_uit(['ok' => false], 400);
    $tid = hr_team($db, 'tk', $tk);
    if ($tid === '') { // nog eens versturen maakt geen tweede groep
      $n = hr_tekst(isset($in['n']) ? $in['n'] : '', 28, $BLOCK); $c = isset($in['c']) && is_string($in['c']) ? $in['c'] : '';
      if ($n === '') hr_uit(['ok' => false, 'fout' => 'naam'], 422); if (!in_array($c, $LANDEN, true)) hr_uit(['ok' => false, 'fout' => 'land'], 422);
      if (count($db['t']) >= HR_MAXGROEPEN) hr_uit(['ok' => false, 'fout' => 'vol'], 507);
      $tid = 't' . hr_code(9); $db['t'][$tid] = ['n' => $n, 'c' => $c, 'ci' => hr_tekst(isset($in['ci']) ? $in['ci'] : '', 24, $BLOCK, true), 'open' => empty($in['open']) ? 0 : 1, 'ac' => -1, 'j' => hr_code(10), 'tk' => hash('sha256', 'he-trainer|' . $tk), 's' => $nu, 'm' => $nu];
      $SEIN['trainer'] = 'Een trainer heeft een hardloopgroep gemaakt.';
    }
  } elseif ($wat === 'kijk' || $wat === 'meedoe' || $wat === 'check') { // loper met een uitnodiging
    $tid = hr_team($db, 'j', isset($in['j']) ? $in['j'] : ''); if ($tid === '') hr_uit(['ok' => false, 'fout' => 'weg'], 404);
    $n = 0; $zt = false; foreach ($db['p'] as $u) if (isset($u['gt']) && $u['gt'] === $tid) { $n++; if (!empty($u['los'])) $zt = true; } // nooit de namen
    $ben = ''; $code = isset($in['code']) ? $in['code'] : '';
    if ($wat === 'check' || $code !== '') { // eenmalige code van de trainer
      if (!hr_rem('c|' . $key, 10, 3600) || !hr_rem('ci|' . hr_ip(), 40, 3600)) { hr_misbruik('codes'); hr_uit(['ok' => false, 'fout' => 'druk'], 429); }
      $ben = hr_codezoek($db, $tid, $code);
      if ($ben === '') { if (!hr_schrijf($file, $db)) hr_uit(['ok' => false, 'fout' => 'opslag'], 503); hr_uit(['ok' => false, 'fout' => 'code'], 403); }
    }
    if ($wat === 'check') $uit = ['ok' => true, 'n' => $db['p'][$ben]['n'] === 'Loper' ? '' : $db['p'][$ben]['n']];
    if ($wat === 'meedoe') {
      if (isset($db['blok'][$key]) || !isset($db['p'][$key])) hr_uit(['ok' => false, 'fout' => isset($db['blok'][$key]) ? 'blok' : 'eerst'], 403);
      $al = isset($db['p'][$key]['gt']) && $db['p'][$key]['gt'] === $tid;
      if (!$al && $ben === '' && $n >= HR_MAXLEDEN) hr_uit(['ok' => false, 'fout' => 'vol'], 422);
      $db['p'][$key]['gt'] = $tid;
      if ($ben !== '') { // de trainer had deze loper al toegevoegd: runs samenvoegen, met een reservekopie voor 7 dagen
        $o = $db['p'][$ben]; unset($o['cd']); $ids = array_column($db['p'][$key]['r'], 'i'); $tr = [];
        foreach ($db['p'][$key]['r'] as $q) if (!empty($q['tr'])) $tr[] = $q['i'];
        $db['t'][$tid]['ov'][$key] = ['t' => time(), 'k' => $ben, 'u' => $o, 'tr' => $tr]; $db['p'][$key]['ov'] = $nu;
        foreach ($o['r'] as $q) if (!in_array($q['i'], $ids, true)) $db['p'][$key]['r'][] = $q;
        if (isset($o['nb'])) { if (!isset($db['p'][$key]['nb'])) $db['p'][$key]['nb'] = $o['nb']; if (hr_klein($db['p'][$key]['n']) === hr_klein($o['nb'])) $db['p'][$key]['n'] = 'Loper'; }
        foreach ($db['m'] as $i => $m) if ($m['k'] === $ben) $db['m'][$i]['k'] = $key;
        hr_losuit($db, $ben); unset($db['p'][$ben]);
      }
      hr_plaats($db, $key); $db['t'][$tid]['s'] = $nu; $wijzig = true;
    }
    if ($uit === null) { $t = $db['t'][$tid]; $uit = ['ok' => true, 'groep' => ['n' => $t['n'], 'c' => $t['c'], 'ci' => $t['ci'], 'open' => $t['open'], 'lopers' => $n], 'zt' => $zt, 'lid' => isset($db['p'][$key]['gt']) && $db['p'][$key]['gt'] === $tid]; }
  } elseif ($wat === 'eruit') { if (isset($db['p'][$key]['gt'])) { unset($db['p'][$key]['gt']); hr_plaats($db, $key); $wijzig = true; } $uit = ['ok' => true]; }
  else { // hieronder alleen de trainer, met zijn sleutel
    $tid = hr_team($db, 'tk', isset($in['tk']) ? $in['tk'] : ''); if ($tid === '') { hr_uit(['ok' => false, 'fout' => 'weg'], 404); }
    $lid = isset($in['id']) ? hr_lid($db, $tid, (string)(is_string($in['id']) ? $in['id'] : '')) : ''; $T = &$db['t'][$tid]; $T['s'] = $nu; $nee = [];
    if ($wat === 'zet') {
      if (isset($in['n'])) { $n = hr_tekst($in['n'], 28, $BLOCK); if ($n === '') hr_uit(['ok' => false, 'fout' => 'naam'], 422); $T['n'] = $n; }
      if (isset($in['open'])) $T['open'] = $in['open'] ? 1 : 0;
      if (isset($in['ac']) && is_int($in['ac']) && $in['ac'] >= -1 && $in['ac'] <= 3) $T['ac'] = $in['ac'];
      if (!empty($in['nieuw'])) $T['j'] = hr_code(10);
    } elseif ($wat === 'erbij') {
      if (!isset($in['lft']) || $in['lft'] !== true) hr_uit(['ok' => false, 'fout' => 'leeftijd'], 422); // de trainer moet de leeftijdsvraag hebben gezien
      $jong = isset($in['jong']) && is_array($in['jong']) ? $in['jong'] : []; $oud = isset($in['oud']) && $in['oud'] === true;
      $n = 0; foreach ($db['p'] as $u) if (isset($u['gt']) && $u['gt'] === $tid) $n++;
      foreach (array_slice(isset($in['namen']) && is_array($in['namen']) ? array_values($in['namen']) : [], 0, 60) as $i => $q) {
        $nm = hr_tekst($q, 20, $BLOCK); if ($nm === '' || hr_verborgen($db, $tid, $nm)) { $nee[] = 'naam'; continue; } $lf = in_array($i, $jong, true) ? 1 : 2; if ($lf === 1 && !$oud) { $nee[] = 'ouder'; continue; }
        if ($n >= HR_MAXLEDEN || count($db['p']) >= HR_MAXLOPERS) { $nee[] = 'vol'; continue; }
        $db['p']['m' . hr_code(24)] = ['r' => [], 'n' => $nm, 'c' => $T['c'], 'ci' => $T['ci'], 'g' => '', 'a' => -1, 's' => $nu, 'gt' => $tid, 'los' => 1, 'lf' => $lf] + ($lf === 1 ? ['jo' => $nu] : []); $n++;
      }
    } elseif ($wat === 'lidnaam') { $n = hr_tekst(isset($in['n']) ? $in['n'] : '', 20, $BLOCK); if ($lid === '' || empty($db['p'][$lid]['los'])) hr_uit(['ok' => false, 'fout' => 'weg'], 404); if ($n === '' || hr_verborgen($db, $tid, $n)) hr_uit(['ok' => false, 'fout' => 'naam'], 422); $db['p'][$lid]['n'] = $n; }
    elseif ($wat === 'lidlft') { // leeftijd van een loper zonder telefoon
      $lf = isset($in['lf']) ? $in['lf'] : 0; if ($lid === '' || empty($db['p'][$lid]['los'])) hr_uit(['ok' => false, 'fout' => 'weg'], 404);
      if ($lf !== 1 && $lf !== 2) hr_uit(['ok' => false, 'fout' => 'leeftijd'], 422); if ($lf === 1 && (!isset($in['oud']) || $in['oud'] !== true)) hr_uit(['ok' => false, 'fout' => 'ouder'], 422);
      $db['p'][$lid]['lf'] = $lf; if ($lf === 1) $db['p'][$lid]['jo'] = $nu; else unset($db['p'][$lid]['jo']);
    } elseif ($wat === 'code') { // eenmalige overnamecode; de cijfers gaan één keer naar de trainer
      if ($lid === '' || empty($db['p'][$lid]['los'])) hr_uit(['ok' => false, 'fout' => 'weg'], 404);
      if (!hr_rem('cm|' . $tid, 60, 3600)) hr_uit(['ok' => false, 'fout' => 'druk'], 429);
      do { $code = sprintf('%06d', random_int(0, 999999)); $dub = false; foreach ($db['p'] as $k => $u) if ((string)$k !== $lid && isset($u['gt']) && $u['gt'] === $tid && hr_codeaan($u) && hash_equals($u['cd']['h'], hr_codehash($u['cd']['z'], $code))) $dub = true; } while ($dub);
      $z = bin2hex(random_bytes(8)); $db['p'][$lid]['cd'] = ['z' => $z, 'h' => hr_codehash($z, $code), 't' => time(), 'f' => 0]; $toon = ['code' => $code, 'codeid' => hr_pub($lid)];
    } elseif ($wat === 'draaiterug') { // een overname ongedaan maken, 7 dagen lang
      if ($lid === '' || !isset($T['ov'][$lid])) hr_uit(['ok' => false, 'fout' => 'weg'], 404);
      $o = $T['ov'][$lid]; unset($T['ov'][$lid]); $oud = array_column($o['u']['r'], 'i'); $blijf = [];
      foreach ($db['p'][$lid]['r'] as $q) { if (in_array($q['i'], $oud, true)) continue; if (!empty($q['tr']) && !in_array($q['i'], $o['tr'], true)) $o['u']['r'][] = $q; else $blijf[] = $q; } // wat de trainer daarna invulde, gaat mee terug
      $db['p'][$lid]['r'] = $blijf; unset($db['p'][$lid]['gt'], $db['p'][$lid]['ov']); hr_plaats($db, $lid);
      $o['u']['s'] = $nu; $db['p'][$o['k']] = $o['u']; hr_plaats($db, $o['k']);
    }
    elseif ($wat === 'lidweg') { if ($lid !== '') { unset($T['ov'][$lid]); if (!empty($db['p'][$lid]['los'])) { if (isset($db['p'][$lid]['nb'])) $T['nb'][] = $db['p'][$lid]['nb']; hr_losuit($db, $lid); unset($db['p'][$lid]); } else { unset($db['p'][$lid]['gt']); hr_plaats($db, $lid); } } }
    elseif ($wat === 'runweg') { $i = isset($in['run']) && is_string($in['run']) ? $in['run'] : ''; if ($lid !== '') $db['p'][$lid]['r'] = array_values(array_filter($db['p'][$lid]['r'], function ($q) use ($i) { return $q['i'] !== $i || empty($q['tr']); })); } // alleen runs die een trainer invulde
    elseif ($wat === 'weg') { unset($T); hr_teamweg($db, $tid); $uit = ['ok' => true]; }
    elseif ($wat === 'training') {
      $d = hr_dag(isset($in['d']) ? $in['d'] : null); $b = isset($in['b']) && is_string($in['b']) && preg_match('/^[a-z0-9]{8,16}$/D', $in['b']) ? $in['b'] : '';
      if ($d === null || $d > $nu + 1 || $d < $nu - 8 || $b === '') hr_uit(['ok' => false, 'fout' => 'dag'], 422);
      $t = isset($in['t']) && is_string($in['t']) && in_array($in['t'], ['r', 's', 't', 'i', 'o', 'w'], true) ? $in['t'] : 'o'; $x = isset($in['x']) && is_int($in['x']) ? $in['x'] & 3 : 0; $m = isset($in['m']) && is_int($in['m']) ? max(0, min(HR_MAXHOOG, $in['m'])) : 0;
      foreach (array_slice(isset($in['r']) && is_array($in['r']) ? array_values($in['r']) : [], 0, HR_MAXLEDEN) as $q) {
        if (!is_array($q) || !isset($q[0], $q[1]) || !is_string($q[0]) || !(is_int($q[1]) || is_float($q[1]))) continue;
        $k = hr_lid($db, $tid, $q[0]); if ($k === '') continue; $km = round($q[1], 1); $id = substr(hash('sha256', $b . '|' . $q[0]), 0, 14);
        if (in_array($id, array_column($db['p'][$k]['r'], 'i'), true)) continue; // al opgeslagen: niet dubbel
        $dk = $km; $dn = 1; foreach ($db['p'][$k]['r'] as $o) if ($o['d'] === $d) { $dk += $o['k']; $dn++; }
        if (!($km >= 0.5 && $km <= HR_MAXKM) || $dn > HR_MAXPERDAG || $dk > HR_MAXKM) { $nee[] = $db['p'][$k]['n']; continue; }
        $db['p'][$k]['r'][] = ['i' => $id, 'd' => $d, 'k' => $km, 'm' => (int)min($m, floor($km * HR_HOOGPERKM)), 't' => $t, 'x' => $x, 'tr' => 1]; $db['p'][$k]['s'] = $nu; hr_groep($db, hr_maandag($d), $k);
        if ($km > HR_MELDKM || $dk > HR_MELDDAG) hr_meld($db, $k, hr_maandag($d), 'ver', 'auto');
      }
    } elseif ($wat !== 'zie') hr_uit(['ok' => false], 400);
    unset($T); $wijzig = true;
  }
  if ($wat === 'maak') $wijzig = true;
  if ($wijzig && !hr_schrijf($file, $db)) hr_uit(['ok' => false, 'fout' => 'opslag'], 503);
  if ($uit === null) { $uit = hr_tzie($db, $tid, $vandaag); if (!empty($nee)) $uit['nee'] = $nee; if (isset($toon)) $uit += $toon; }
  hr_uit($uit);
}
if ($act === 'opslaan') {
  if (isset($db['blok'][$key])) hr_uit(['ok' => false, 'fout' => 'blok'], 403);
  $nm = hr_tekst(isset($in['n']) ? $in['n'] : '', 20, $BLOCK);
  if ($nm === '') hr_uit(['ok' => false, 'fout' => 'naam'], 422);
  $c = isset($in['c']) && is_string($in['c']) ? $in['c'] : '';
  if (!in_array($c, $LANDEN, true)) hr_uit(['ok' => false, 'fout' => 'land'], 422);
  // leeftijd: 1 = 15, 16 of 17 jaar met toestemming, 2 = 18 jaar of ouder. Jonger dan 15 doet niet mee.
  $oa = isset($db['p'][$key]) ? $db['p'][$key] : []; $lf = isset($in['lf']) ? $in['lf'] : (isset($oa['lf']) ? $oa['lf'] : (isset($in['a']) && is_int($in['a']) && $in['a'] > 0 && $in['a'] <= 15 ? 2 : null));
  if ($lf === null) hr_uit(['ok' => false, 'fout' => 'leeftijd'], 422);
  if ($lf !== 1 && $lf !== 2) hr_uit(['ok' => false, 'fout' => 'jong'], 422);
  if ($lf === 1 && !isset($oa['jo']) && (!isset($in['oud']) || $in['oud'] !== true)) hr_uit(['ok' => false, 'fout' => 'ouder'], 422);
  if (!isset($db['p'][$key])) {
    if (count($db['p']) >= HR_MAXLOPERS) hr_uit(['ok' => false, 'fout' => 'vol'], 507);
    if (!hr_rem('n|' . hr_ip(), 60, 3600)) hr_uit(['ok' => false, 'fout' => 'druk'], 429);
    $db['p'][$key] = ['r' => [], 'sd' => $nu]; // sd: eerste dag, voor de stemronde
  }
  $u = $db['p'][$key];
  $naamweg = isset($u['nb']) && hr_klein($u['nb']) === hr_klein($nm); if ($naamweg) $nm = 'Loper'; // door John verborgen naam komt niet terug
  $u['n'] = $nm; $u['c'] = $c; $u['ci'] = hr_tekst(isset($in['ci']) ? $in['ci'] : '', 24, $BLOCK, true);
  $g = isset($in['g']) ? $in['g'] : ''; $a = isset($in['a']) ? $in['a'] : -1;
  if (($g === 'm' || $g === 'v') && is_int($a) && $a >= 0 && $a <= 15) { $u['g'] = $g; $u['a'] = $a; } else { $u['g'] = ''; $u['a'] = -1; }
  $u['lf'] = $lf; if ($lf === 1) { if (!isset($u['jo'])) $u['jo'] = $nu; if ($u['g'] !== '') $u['a'] = 0; } else unset($u['jo']);
  $u['s'] = $nu;
  if (isset($in['hw']) && is_array($in['hw'])) { // wens: horloge of app koppelen
    $u['hw'] = array_values(array_filter(HR_HORLOGE, function ($h) use ($in) { return in_array($h, $in['hw'], true); }));
    $u['ho'] = in_array('anders', $u['hw'], true) ? hr_tekst(isset($in['ho']) ? $in['ho'] : '', 24, $BLOCK) : '';
  }
  $weg = array_filter(array_slice(isset($in['del']) && is_array($in['del']) ? array_values($in['del']) : [], 0, 60), 'is_string');
  if ($weg) $u['r'] = array_values(array_filter($u['r'], function ($r) use ($weg) { return !in_array($r['i'], $weg, true); }));
  $ids = array_column($u['r'], 'i'); $nieuw = []; $ver = [];
  foreach (array_slice(isset($in['runs']) && is_array($in['runs']) ? array_values($in['runs']) : [], 0, 30) as $r) {
    $id = is_array($r) && isset($r['i']) && is_string($r['i']) && preg_match('/^[a-z0-9]{8,16}$/D', $r['i']) ? $r['i'] : '';
    if ($id === '' || in_array($id, $ids, true) || in_array($id, $weg, true)) continue; // al opgeslagen of al gewist: niet dubbel
    $d = hr_dag(isset($r['d']) ? $r['d'] : null);
    if ($d === null || $d > $nu + 1 || $d < $nu - 8) { $nee[] = [$id, 'dag']; continue; }
    $km = isset($r['k']) && (is_int($r['k']) || is_float($r['k'])) ? round($r['k'], 1) : 0;
    if (!($km >= 0.5 && $km <= HR_MAXKM)) { $nee[] = [$id, 'km']; continue; }
    $m = isset($r['m']) && (is_int($r['m']) || is_float($r['m'])) ? (int)round(min(99999, max(-1, $r['m']))) : -1;
    if ($m < 0 || $m > HR_MAXHOOG || $m > $km * HR_HOOGPERKM) { $nee[] = [$id, 'hoog']; continue; }
    $t = isset($r['t']) && is_string($r['t']) && in_array($r['t'], ['r', 's', 't', 'i', 'o', 'w'], true) ? $r['t'] : 'o';
    $x = isset($r['x']) && is_int($r['x']) ? $r['x'] & 3 : 0;
    $dkm = $km; $dn = 1; foreach ($u['r'] as $o) if ($o['d'] === $d) { $dkm += $o['k']; $dn++; }
    if ($dn > HR_MAXPERDAG || $dkm > HR_MAXKM) { $nee[] = [$id, 'vol']; continue; }
    $u['r'][] = ['i' => $id, 'd' => $d, 'k' => $km, 'm' => $m, 't' => $t, 'x' => $x]; $ids[] = $id; $nieuw[hr_maandag($d)] = 1;
    if ($km > HR_MELDKM || $dkm > HR_MELDDAG) $ver[hr_maandag($d)] = 1;
  }
  $db['p'][$key] = $u; $wijzig = true;
  foreach ($nieuw as $w => $x) hr_groep($db, $w, $key);
  foreach ($ver as $w => $x) hr_meld($db, $key, $w, 'ver', 'auto');
}
$mnd = isset($in['maand']) && $in['maand'] === true; $terug = isset($in['vorige']) && $in['vorige'] === true ? 1 : 0;
if ($mnd) { // vaste groepjes van 22 voor de hele maand, ingedeeld zodra iemand kijkt
  $ms = hr_maandstart($vandaag, $terug); $mv = hr_maandstart($vandaag, $terug + 1); $me = hr_maandstart($vandaag, $terug - 1);
  foreach ($db['p'] as $k => $u) foreach ($u['r'] as $r) if ($r['d'] >= $ms && $r['d'] < $me) { $s = 'n' . $ms . (isset($u['gt']) ? '_' . $u['gt'] : ''); if (!isset($db['g'][$s][$k])) { hr_groep($db, $ms, (string)$k, 'n', $mv); $wijzig = true; } break; }
}
if ($wijzig && !hr_schrijf($file, $db)) hr_uit(['ok' => false, 'fout' => 'opslag'], 503);
flock($lock, LOCK_UN); fclose($lock);

$ma = $mnd ? $ms : $deze - 7 * $terug; $len = $mnd ? $me - $ms : 7; $tm = $ma + $len - 1;
$mijngt = isset($db['p'][$key]['gt'], $db['t'][$db['p'][$key]['gt']]) ? $db['p'][$key]['gt'] : ''; $bt = ''; // $bt: bord van deze trainersgroep
if (isset($in['j'])) $bt = hr_team($db, 'j', $in['j']);
elseif (isset($in['gid'])) { $bt = hr_team($db, 'id', $in['gid']); if ($bt !== '' && !$db['t'][$bt]['open'] && $bt !== $mijngt) $bt = ''; }
elseif (empty($in['alg'])) $bt = $mijngt;
$wk = ($mnd ? 'n' : 'w') . $ma . ($bt === '' ? '' : '_' . $bt); $gr = isset($db['g'][$wk]) ? $db['g'][$wk] : []; $eigen = isset($gr[$key]) ? $gr[$key] : 0;
$alle = array_values(array_unique(array_values($gr))); sort($alle);
$kies = isset($in['groep']) && is_int($in['groep']) && in_array($in['groep'], $alle, true) ? $in['groep'] : ($eigen ?: ($alle ? $alle[0] : 1));
$openb = []; $deel = []; $tot = 0; $aantal = 0; $landen = []; $steden = [[], []];
foreach ($db['p'] as $k => $u) {
  if (!$mnd && isset($u['uit']) && $u['uit'] === $ma) continue;
  $ugt = isset($u['gt'], $db['t'][$u['gt']]) ? $u['gt'] : '';
  if ($ugt !== $bt) { if ($bt === '' && $ugt !== '' && $db['t'][$ugt]['open']) { $kk = 0; foreach ($u['r'] as $r) if ($r['d'] >= $ma && $r['d'] <= $tm) $kk += $r['k']; if ($kk) $openb[$ugt] = [(isset($openb[$ugt]) ? $openb[$ugt][0] : 0) + 1, (isset($openb[$ugt]) ? $openb[$ugt][1] : 0) + $kk]; } continue; }
  $som = 0; $x = 0; foreach ($u['r'] as $r) if ($r['d'] >= $ma && $r['d'] <= $tm) { $som += $r['k']; $x++; }
  if (!$x) continue;
  $tot += $som; $aantal++; $landen[$u['c']] = 1; $g = isset($gr[$k]) ? $gr[$k] : 1;
  if ($g !== $kies) continue;
  $deel[$k] = $u; $z = $u['c'] === 'NL' ? 1 : 0; if ($u['ci'] !== '' && !hr_jong($u)) $steden[$z][$u['ci']] = (isset($steden[$z][$u['ci']]) ? $steden[$z][$u['ci']] : 0) + 1;
}
$ac = $bt === '' || $mnd ? -1 : $db['t'][$bt]['ac']; $uit = hr_bord($deel, $ma, $vandaag, $key, $ac, $len, !empty($in['plaatje']) ? 2 : ($bt !== '' && $bt === $mijngt ? 0 : 1)); if ($mnd) $uit['maand'] = $len;
$namen = []; foreach ([1, 0] as $z) if ($steden[$z]) { arsort($steden[$z]); $namen[] = (string)key($steden[$z]); }
$uit['km'] = round($tot, 1); $uit['allen'] = $aantal; $uit['landen'] = count($landen);
$uit['groep'] = $kies; $uit['groepen'] = $alle ?: [1]; $uit['eigen'] = $eigen; $uit['steden'] = $namen;
if ($bt !== '') { $t = $db['t'][$bt]; $uit['team'] = ['n' => $t['n'], 'c' => $t['c'], 'ci' => $t['ci'], 'open' => $t['open'], 'lid' => $bt === $mijngt, 'ac' => $ac] + ($bt === $mijngt || isset($in['j']) ? ['j' => $t['j']] : []); $uit['steden'] = []; }
else { uasort($openb, function ($a, $b) { return $b[1] <=> $a[1]; }); $uit['open'] = []; foreach (array_slice($openb, 0, 50, true) as $id => $q) $uit['open'][] = ['id' => (string)$id, 'n' => $db['t'][$id]['n'], 'c' => $db['t'][$id]['c'], 'ci' => $db['t'][$id]['ci'], 'lopers' => $q[0], 'km' => round($q[1], 1)]; }
$uit['mijngroep'] = $mijngt !== '' ? $db['t'][$mijngt]['n'] : ''; $uit['trr'] = []; // runs die de trainer voor deze loper invulde
if (isset($db['p'][$key])) foreach ($db['p'][$key]['r'] as $r) if (!empty($r['tr']) && $r['d'] >= $deze - 7) $uit['trr'][] = [$r['i'], hr_datum($r['d']), $r['k'], $r['m'], $r['t'], $r['x']];
$uit['maan'] = hm_kort($db, isset($db['p'][$key]) ? $db['p'][$key]['c'] : ($bt !== '' ? $db['t'][$bt]['c'] : ''), hm_vandaag());
$uit['nee'] = $nee; $uit['bekend'] = isset($db['p'][$key]); $uit['naamweg'] = !empty($naamweg);
hr_uit($uit);
