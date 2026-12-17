<?php
/* Gedeeld scorebord voor 'Laat de buitenwereld even verdwijnen' (happyelectra.africa).
 * 13-12-2026 (besluit John): één scorebord voor alle bezoekers.
 * - Geen bezoekerscode, geen naam van de bezoeker nodig: elke telefoon heeft een eigen
 *   willekeurige spel-sleutel; de server bewaart alleen een hash daarvan.
 * - Alleen een zelfgekozen bijnaam (max. 20 tekens) en de beste score per spel.
 * - Opslag buiten de webmap: naast de reservekopie uit /etc/happyelectra/wash-config.php
 *   (als die map schrijfbaar is), anders in de tijdelijke map van de server.
 * - Geen sleutels of geheimen in dit bestand.
 * Controle in de browser: /wash/scores.php?controle=1
 */
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$GAMES = ['bouw', 'groove', 'bdm', 'runner', 'flipper'];
// 17-12-2026 (verzoek John): elk spel telt even zwaar. Zelfde som als games/punten.js: de score van ongeveer 5 minuten spelen is 500 punten, zonder maximum (0.255).
// Opgeslagen blijft de spelscore zelf; omrekenen gebeurt alleen bij het tonen, dus oude scores tellen eerlijk mee.
$REF = ['bouw' => 500, 'groove' => 450, 'bdm' => 2500, 'runner' => 1300, 'flipper' => 25000];
function he_punten($g, $v) { global $REF; return (isset($REF[$g]) && $v > 0) ? (int)round(500 * $v / $REF[$g]) : 0; }
$MAXSCORE = 10000000;   // grens per spel tegen onzin-getallen
$MAXPLAYERS = 5000;    // daarna vallen de oudste spelers zonder punten weg
$BLOCK = ['fuck', 'shit', 'kut', 'hoer', 'nigger', 'nigga', 'kanker', 'putain', 'merde', 'connard', 'pute']; // ruwe woorden (uitbreidbaar)

function he_store_dir() {
  $cfg = '/etc/happyelectra/wash-config.php';
  if (is_readable($cfg)) {
    $BACKUP_FILE = '';
    require $cfg; // gebruikt alleen $BACKUP_FILE (de map); niets wordt getoond
    if (!empty($BACKUP_FILE)) {
      $d = dirname($BACKUP_FILE);
      if (is_dir($d) && is_writable($d)) return $d;
    }
  }
  $d = sys_get_temp_dir() . '/he_scores';
  if (!is_dir($d)) @mkdir($d, 0700, true);
  return $d;
}
$dir = he_store_dir();
$file = $dir . '/he_scoreboard.json';

if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['controle'])) {
  echo json_encode(['ok' => true, 'php' => PHP_VERSION, 'opslag_schrijfbaar' => is_writable($dir), 'blijvend' => (strpos($dir, sys_get_temp_dir()) !== 0)]);
  exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); echo json_encode(['ok' => false]); exit; }

$raw = file_get_contents('php://input');
if ($raw === false || strlen($raw) > 4000) { http_response_code(413); echo json_encode(['ok' => false]); exit; }
$in = json_decode($raw, true);
if (!is_array($in)) { http_response_code(400); echo json_encode(['ok' => false]); exit; }

$sec = isset($in['sec']) ? (string)$in['sec'] : '';
if (!preg_match('/^[A-Za-z0-9]{16,40}$/', $sec)) { http_response_code(400); echo json_encode(['ok' => false]); exit; }
$key = substr(hash('sha256', 'he-score|' . $sec), 0, 24);
$act = isset($in['act']) ? (string)$in['act'] : 'top';

function he_clean_name($n, $BLOCK) {
  $n = preg_replace('/[\x00-\x1F\x7F<>"`\\\\]/u', '', (string)$n);
  $n = trim(preg_replace('/\s+/u', ' ', $n));
  if (function_exists('mb_substr')) $n = mb_substr($n, 0, 20); else $n = substr($n, 0, 20);
  $low = function_exists('mb_strtolower') ? mb_strtolower($n) : strtolower($n);
  foreach ($BLOCK as $w) { if ($w !== '' && preg_match('/(^|[^\p{L}])' . preg_quote($w, '/') . '([^\p{L}]|$)/u', $low)) return ''; }
  return $n;
}

$fp = @fopen($file, 'c+');
if (!$fp) { http_response_code(503); echo json_encode(['ok' => false, 'fout' => 'opslag']); exit; }
flock($fp, LOCK_EX);
$cur = stream_get_contents($fp);
$db = json_decode($cur ?: '{}', true);
if (!is_array($db) || !isset($db['p']) || !is_array($db['p'])) $db = ['p' => []];

$changed = false;
if ($act === 'save') {
  // maximaal 30 keer opslaan per 10 minuten per IP-adres
  $ip = isset($_SERVER['REMOTE_ADDR']) ? (string)$_SERVER['REMOTE_ADDR'] : 'onbekend';
  if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) && !empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
    $xff = array_map('trim', explode(',', (string)$_SERVER['HTTP_X_FORWARDED_FOR']));
    $laatste = end($xff); if (filter_var($laatste, FILTER_VALIDATE_IP)) $ip = $laatste;
  }
  $rlDir = sys_get_temp_dir() . '/he_scores_rl'; if (!is_dir($rlDir)) @mkdir($rlDir, 0700, true);
  $rlFile = $rlDir . '/' . hash('sha256', $ip) . '.txt'; $nu = time(); $st = [];
  if (is_readable($rlFile)) foreach (explode("\n", (string)@file_get_contents($rlFile)) as $t) { if ($t !== '' && ($nu - (int)$t) < 600) $st[] = (int)$t; }
  if (count($st) < 30) {
    $st[] = $nu; @file_put_contents($rlFile, implode("\n", $st), LOCK_EX);
    $p = isset($db['p'][$key]) ? $db['p'][$key] : ['n' => '', 's' => []];
    $nm = he_clean_name(isset($in['name']) ? $in['name'] : '', $BLOCK);
    if ($nm !== '') $p['n'] = $nm;
    if (isset($in['scores']) && is_array($in['scores'])) {
      foreach ($GAMES as $g) {
        $v = isset($in['scores'][$g]) ? (int)$in['scores'][$g] : 0;
        if ($v < 0) $v = 0; if ($v > $MAXSCORE) $v = $MAXSCORE;
        $old = isset($p['s'][$g]) ? (int)$p['s'][$g] : 0;
        if ($v > $old) $p['s'][$g] = $v;
      }
    }
    $p['t'] = $nu;
    $db['p'][$key] = $p; $changed = true;
    if (count($db['p']) > $MAXPLAYERS) {
      uasort($db['p'], function ($a, $b) { return (isset($a['t']) ? $a['t'] : 0) - (isset($b['t']) ? $b['t'] : 0); });
      $db['p'] = array_slice($db['p'], count($db['p']) - $MAXPLAYERS, null, true);
    }
  }
}
if ($changed) { ftruncate($fp, 0); rewind($fp); fwrite($fp, json_encode($db, JSON_UNESCAPED_UNICODE)); fflush($fp); }
flock($fp, LOCK_UN); fclose($fp);

// uitkomst: top 10 (totaal), jouw plaats, record per spel
$rows = [];
foreach ($db['p'] as $k => $p) {
  $tot = 0; $s = [];
  foreach ($GAMES as $g) { $v = he_punten($g, isset($p['s'][$g]) ? (int)$p['s'][$g] : 0); $s[$g] = $v; $tot += $v; }
  if ($tot <= 0) continue;
  $rows[] = ['k' => $k, 'n' => (isset($p['n']) && $p['n'] !== '') ? $p['n'] : '', 'tot' => $tot, 's' => $s];
}
usort($rows, function ($a, $b) { return $b['tot'] - $a['tot']; });
$top = []; $mine = 0;
foreach ($rows as $i => $r) {
  if ($r['k'] === $key) $mine = $i + 1;
  if ($i < 10) $top[] = ['name' => $r['n'], 'total' => $r['tot'], 'me' => ($r['k'] === $key)];
}
$best = [];
foreach ($GAMES as $g) {
  $b = ['score' => 0, 'name' => ''];
  foreach ($rows as $r) { if ($r['s'][$g] > $b['score']) $b = ['score' => $r['s'][$g], 'name' => $r['n']]; }
  $best[$g] = $b;
}
echo json_encode(['ok' => true, 'top' => $top, 'rank' => $mine, 'players' => count($rows), 'best' => $best], JSON_UNESCAPED_UNICODE);
