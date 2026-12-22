<?php
/* Samen een verhaal bouwen (verhaal.js op het startscherm).
 * - Bewaard: welke zin iemand per stap koos, taal, dag. En zinnen of verhalen die iemand zelf naar John stuurt. Geen naam, geen leesbaar IP-adres.
 * - Een eigen zin is pas zichtbaar voor anderen als John hem op zijn dashboard goedkeurt. Een heel eigen verhaal leest alleen John.
 * - Buiten de webmap, hooguit een jaar.
 */
require_once __DIR__ . '/alarm.php';
function hv_map() { return he_al_map('he_verhaal'); }
function hv_lees() { // null = kapot bestand
  $f = hv_map() . '/he_verhaal.json'; if (!is_file($f)) return ['b' => [], 'z' => [], 'r' => [], 's' => bin2hex(random_bytes(16))];
  $d = json_decode((string)@file_get_contents($f), true); return is_array($d) && isset($d['b'], $d['z'], $d['s']) && is_array($d['b']) && is_array($d['z']) ? $d : null;
}
function hv_schrijf($d) { $f = hv_map() . '/he_verhaal.json'; $js = json_encode($d, JSON_UNESCAPED_UNICODE); $t = $f . '.nieuw';
  if ($js === false || @file_put_contents($t, $js) !== strlen($js) || !@chmod($t, 0600) || !@rename($t, $f)) { @unlink($t); return false; } return true; }
function hv_slot() { $m = hv_map(); if (!is_dir($m)) @mkdir($m, 0700, true); $l = @fopen($m . '/he_verhaal.lock', 'c'); return $l && flock($l, LOCK_EX) ? $l : null; }
function hv_stand($d) { // hoe vaak elke zin gekozen is, en de goedgekeurde zinnen van bezoekers
  $n = array_fill(0, 5, [0, 0, 0, 0]); foreach ($d['b'] as $x) foreach ($x['c'] as $i => $k) if ($i < 5 && $k >= 0 && $k < 4) $n[$i][$k]++;
  $z = array_fill(0, 5, []); foreach ($d['z'] as $x) if ($x['g'] === 1 && $x['p'] < 5) $z[$x['p']][] = ['x' => $x['x'], 'l' => $x['l']];
  foreach ($z as $i => $q) $z[$i] = array_slice($q, -12);
  $tot = count($d['b']); return ['n' => $tot, 'k' => $tot >= 10 ? $n : null, 'z' => $z]; // pas vanaf 10 bouwers
}
function hv_beheer($d) { return ['n' => count($d['b']), 'z' => array_slice(array_reverse($d['z']), 0, 300)]; }
function hv_bdoe($id, $wat) { // dashboard: goedkeuren, terugzetten, gelezen of weg
  $l = hv_slot(); if (!$l) return false; $d = hv_lees(); if ($d === null) return false; $r = [];
  foreach ($d['z'] as $x) { if ($x['i'] === $id) { if ($wat === 'weg') continue; $x['g'] = $wat === 'goed' && $x['p'] < 5 ? 1 : ($wat === 'gezien' ? 2 : 0); } $r[] = $x; }
  $d['z'] = $r; $ok = hv_schrijf($d); flock($l, LOCK_UN); return $ok;
}
if (!isset($_SERVER['SCRIPT_FILENAME']) || realpath($_SERVER['SCRIPT_FILENAME']) !== __FILE__) return; // dashboard gebruikt alleen de functies
header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: no-store'); header('X-Content-Type-Options: nosniff');
function hv_uit($a, $c = 200) { http_response_code($c); echo json_encode($a, JSON_UNESCAPED_UNICODE); exit; }
if ($_SERVER['REQUEST_METHOD'] === 'GET') { $d = hv_lees(); if (isset($_GET['controle'])) { $m = hv_map(); if (!is_dir($m)) @mkdir($m, 0700, true); hv_uit(['ok' => is_writable($m) && $d !== null, 'blijvend' => he_al_vast()[0] !== '']); } if ($d === null) hv_uit(['ok' => false], 503); hv_uit(['ok' => true, 'stand' => hv_stand($d)]); }
if ($_SERVER['REQUEST_METHOD'] !== 'POST') hv_uit(['ok' => false], 405);
if (isset($_SERVER['HTTP_SEC_FETCH_SITE']) && !in_array($_SERVER['HTTP_SEC_FETCH_SITE'], ['same-origin', 'none'], true)) hv_uit(['ok' => false], 403);
$raw = (string)file_get_contents('php://input', false, null, 0, 6001); if (strlen($raw) > 6000) hv_uit(['ok' => false], 413);
$in = json_decode($raw, true); if (!is_array($in)) hv_uit(['ok' => false], 400);
$k = function ($n, $re) use ($in) { return isset($in[$n]) && is_string($in[$n]) && preg_match($re, $in[$n]) ? $in[$n] : null; };
$toe = $k('toestel', '/^[0-9a-f]{32}$/D'); $taal = $k('taal', '/^(nl|en|fr|es|sw|tw|su)$/D'); $id = $k('id', '/^[0-9a-f]{16}$/D');
if ($toe === null || $taal === null) hv_uit(['ok' => false], 400);
$c = null; $x = null; $p = 9;
if (isset($in['c'])) { $c = $in['c']; if (!is_array($c) || count($c) !== 5 || array_keys($c) !== [0, 1, 2, 3, 4]) hv_uit(['ok' => false], 400); foreach ($c as $q) if (!is_int($q) || $q < -1 || $q > 3) hv_uit(['ok' => false], 400); } // -1 = eigen zin
elseif (isset($in['tekst'])) {
  $p = isset($in['stap']) && is_int($in['stap']) && ($in['stap'] === 9 || ($in['stap'] >= 0 && $in['stap'] < 5)) ? $in['stap'] : null; if ($p === null || $id === null) hv_uit(['ok' => false], 400);
  $t = is_string($in['tekst']) && preg_match('//u', $in['tekst']) ? $in['tekst'] : ''; $t = trim((string)preg_replace('/[^\P{C}\n]/u', '', $t)); if ($p < 5) $t = trim((string)preg_replace('/\s+/u', ' ', $t));
  if (preg_match('/^.{0,' . ($p < 5 ? 200 : 1500) . '}/us', $t, $m)) $t = $m[0]; if (preg_match_all('/\p{L}/u', $t) < 3) hv_uit(['ok' => false, 'fout' => 'leeg'], 422);
  if (preg_match('~https?:|www\.|@|(\d[\s().-]?){8,}~iu', $t)) hv_uit(['ok' => false, 'fout' => 'contact'], 422); // geen links, adressen of telefoonnummers
  $x = $t;
} else hv_uit(['ok' => false], 400);
$l = hv_slot(); if (!$l) hv_uit(['ok' => false], 503); $db = hv_lees(); if ($db === null) hv_uit(['ok' => false], 503); // kapot bestand nooit overschrijven
$ip = isset($_SERVER['REMOTE_ADDR']) ? (string)$_SERVER['REMOTE_ADDR'] : ''; if (preg_match('/^(10\.|127\.|192\.168\.|172\.(1[6-9]|2\d|3[01])\.|::1$|f[cd])/i', $ip) && !empty($_SERVER['HTTP_X_FORWARDED_FOR'])) { $q = array_map('trim', explode(',', (string)$_SERVER['HTTP_X_FORWARDED_FOR'])); $ip = (string)end($q); }
$nu = time(); $dag = intdiv($nu, 86400); $h = hash('sha256', $db['s'] . $ip); $tk = substr(hash('sha256', $db['s'] . $toe), 0, 32);
$db['r'] = array_values(array_filter(isset($db['r']) && is_array($db['r']) ? $db['r'] : [], function ($q) use ($nu) { return $q[0] > $nu - 3600; }));
$w = $x === null ? 0 : 1; $van = 0; foreach ($db['r'] as $q) if ($q[1] === $h && $q[2] === $w) $van++; if ($van >= ($w ? 20 : 60)) hv_uit(['ok' => false, 'fout' => 'druk'], 429); // ruim genoeg voor een klas op één wifi
foreach ($db['b'] as $q => $y) if ($y['d'] < $dag - 365) unset($db['b'][$q]); $db['z'] = array_values(array_filter($db['z'], function ($q) use ($nu) { return $q['t'] > $nu - 365 * 86400; }));
if ($w) {
  foreach ($db['z'] as $q) if ($q['i'] === $id) hv_uit(['ok' => true]); // al binnen
  if (count($db['z']) >= 2000) hv_uit(['ok' => false, 'fout' => 'druk'], 429);
  $db['z'][] = ['i' => $id, 't' => $nu, 'p' => $p, 'x' => $x, 'l' => $taal, 'g' => 0];
} else { if (!isset($db['b'][$tk]) && count($db['b']) >= 20000) hv_uit(['ok' => false, 'fout' => 'druk'], 429); $db['b'][$tk] = ['c' => $c, 'l' => $taal, 'd' => $dag]; }
$db['r'][] = [$nu, $h, $w]; if (!hv_schrijf($db)) hv_uit(['ok' => false], 503); flock($l, LOCK_UN); fclose($l);
echo json_encode(['ok' => true, 'stand' => hv_stand($db)], JSON_UNESCAPED_UNICODE); if (function_exists('fastcgi_finish_request')) fastcgi_finish_request();
if ($w) he_alarm('verhaal', 'Er is een nieuwe zin of een nieuw verhaal van een bezoeker.');
