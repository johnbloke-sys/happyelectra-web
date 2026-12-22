<?php
/* Hoe graag willen bezoekers een verbetering? Cijfer 1 tot 5, vijf verbeteringen per app (feedback.js).
 * - Bewaard: cijfers, taal, land, dag. Geen naam, geen leesbaar IP-adres. Van het toestel alleen een onleesbare code, zodat iemand zijn cijfer kan aanpassen.
 * - Eén antwoord per toestel per verbetering. Buiten de webmap, hooguit een jaar.
 */
require_once __DIR__ . '/alarm.php';
function hs_map() { return he_al_map('he_stem'); }
function hs_lees() { // null = kapot bestand
  $f = hs_map() . '/he_stem.json'; if (!is_file($f)) return ['s' => ['hardlopen' => [], 'leefstijl' => []], 'r' => [], 'z' => bin2hex(random_bytes(16))];
  $d = json_decode((string)@file_get_contents($f), true); return is_array($d) && isset($d['s']['hardlopen'], $d['s']['leefstijl'], $d['z']) && is_array($d['s']['hardlopen']) && is_array($d['s']['leefstijl']) ? $d : null;
}
function hs_stand($d) { // voor het dashboard: per app, per land en taal, per verbetering hoe vaak elk cijfer
  $u = []; foreach (['hardlopen', 'leefstijl'] as $a) { $u[$a] = []; foreach ($d['s'][$a] as $x) { $k = $x['l'] . '|' . $x['t']; if (!isset($u[$a][$k])) $u[$a][$k] = array_fill(0, 5, [0, 0, 0, 0, 0]); foreach ($x['c'] as $i => $c) if ($c >= 1 && $c <= 5 && $i >= 0 && $i < 5) $u[$a][$k][$i][$c - 1]++; } if (!$u[$a]) $u[$a] = new stdClass; } return $u;
}
if (!isset($_SERVER['SCRIPT_FILENAME']) || realpath($_SERVER['SCRIPT_FILENAME']) !== __FILE__) return; // dashboard gebruikt alleen de functies
header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: no-store'); header('X-Content-Type-Options: nosniff');
function hs_uit($a, $c = 200) { http_response_code($c); echo json_encode($a, JSON_UNESCAPED_UNICODE); exit; }
$dir = hs_map(); if (!is_dir($dir)) @mkdir($dir, 0700, true); $file = $dir . '/he_stem.json';
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['controle'])) hs_uit(['ok' => is_writable($dir) && hs_lees() !== null, 'blijvend' => he_al_vast()[0] !== '']);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') hs_uit(['ok' => false], 405);
if (isset($_SERVER['HTTP_SEC_FETCH_SITE']) && !in_array($_SERVER['HTTP_SEC_FETCH_SITE'], ['same-origin', 'none'], true)) hs_uit(['ok' => false], 403);
$raw = (string)file_get_contents('php://input', false, null, 0, 1001); if (strlen($raw) > 1000) hs_uit(['ok' => false], 413);
$in = json_decode($raw, true); if (!is_array($in)) hs_uit(['ok' => false], 400);
$k = function ($n, $re) use ($in) { return isset($in[$n]) && is_string($in[$n]) && preg_match($re, $in[$n]) ? $in[$n] : null; };
$toe = $k('toestel', '/^[0-9a-f]{32}$/D'); $app = $k('app', '/^(hardlopen|leefstijl)$/D'); $taal = $k('taal', '/^(nl|en|fr|es|sw|tw|su)$/D'); $land = (string)$k('land', '/^[A-Z]{2}$/D');
$c = isset($in['c']) && is_array($in['c']) ? $in['c'] : null; if ($toe === null || $app === null || $taal === null || $c === null || count($c) < 1 || count($c) > 5) hs_uit(['ok' => false], 400);
foreach ($c as $i => $x) if (!is_int($i) || $i < 0 || $i > 4 || !is_int($x) || $x < 1 || $x > 5) hs_uit(['ok' => false], 400);
$lock = @fopen($dir . '/he_stem.lock', 'c'); if (!$lock || !flock($lock, LOCK_EX)) hs_uit(['ok' => false], 503);
$db = hs_lees(); if ($db === null) hs_uit(['ok' => false], 503); // kapot bestand nooit overschrijven
$ip = isset($_SERVER['REMOTE_ADDR']) ? (string)$_SERVER['REMOTE_ADDR'] : ''; if (preg_match('/^(10\.|127\.|192\.168\.|172\.(1[6-9]|2\d|3[01])\.|::1$|f[cd])/i', $ip) && !empty($_SERVER['HTTP_X_FORWARDED_FOR'])) { $q = array_map('trim', explode(',', (string)$_SERVER['HTTP_X_FORWARDED_FOR'])); $ip = (string)end($q); }
$nu = time(); $h = hash('sha256', $db['z'] . $ip); $t = substr(hash('sha256', $db['z'] . $app . $toe), 0, 32); $nieuw = !isset($db['s'][$app][$t]);
$db['r'] = array_values(array_filter(isset($db['r']) && is_array($db['r']) ? $db['r'] : [], function ($x) use ($nu) { return $x[0] > $nu - 3600; }));
$al = 0; $ni = 0; foreach ($db['r'] as $x) if ($x[1] === $h) { $al++; $ni += $x[2]; }
if ($al >= 200 || ($nieuw && $ni >= 40)) hs_uit(['ok' => false], 429); // ruim genoeg voor een groep op één wifi
if ($nieuw && count($db['s'][$app]) >= 20000) hs_uit(['ok' => false], 429);
$db['r'][] = [$nu, $h, $nieuw ? 1 : 0]; $dag = intdiv($nu, 86400);
foreach (['hardlopen', 'leefstijl'] as $a) foreach ($db['s'][$a] as $q => $x) if ($x['d'] < $dag - 365) unset($db['s'][$a][$q]);
$oud = $nieuw ? array_fill(0, 5, 0) : $db['s'][$app][$t]['c']; foreach ($c as $i => $x) $oud[$i] = $x;
$db['s'][$app][$t] = ['c' => $oud, 'l' => $land, 't' => $taal, 'd' => $dag];
$js = json_encode($db); $tmp = $file . '.nieuw';
if ($js === false || @file_put_contents($tmp, $js) !== strlen($js) || !@chmod($tmp, 0600) || !@rename($tmp, $file)) { @unlink($tmp); hs_uit(['ok' => false], 503); }
flock($lock, LOCK_UN); fclose($lock);
$st = []; for ($i = 0; $i < 5; $i++) { $n = 0; $s = 0; foreach ($db['s'][$app] as $x) if ($x['c'][$i] > 0) { $n++; $s += $x['c'][$i]; } $st[] = $n >= 10 ? [$n, round($s / $n, 1)] : null; } // pas vanaf 10 antwoorden
hs_uit(['ok' => true, 'stand' => $st]);
