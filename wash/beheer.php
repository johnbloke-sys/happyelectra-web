<?php
/* Dashboard van John (happyelectra.africa/beheer/). Alleen John kan inloggen.
 * - John kiest zijn wachtwoord zelf, één keer, met een startcode. Hier staat alleen de controlesom van die code.
 * - Het wachtwoord wordt alleen als hash bewaard, buiten de webmap (he_beheer.json).
 * - Na inloggen: een willekeurige sleutel in een cookie die scripts niet kunnen lezen, 30 dagen geldig.
 * - Te vaak een fout wachtwoord: even dicht. Elke poging telt mee op het dashboard.
 * - Zonder inloggen geeft dit bestand nooit gegevens. Werkt zonder mbstring.
 */
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header('X-Robots-Tag: noindex, nofollow');
header('Referrer-Policy: no-referrer');
date_default_timezone_set('Europe/Amsterdam');
const START_SOM = '59c5d420a19d496c13e759a6574251b8d74e1c80ce0a6f2c545c06d0b1969c54';
const HB_DAGEN = 30;
$SEIN = []; // seintje naar de telefoon van John, na het antwoord
register_shutdown_function(function () {
  global $SEIN; if (!$SEIN || !is_file(__DIR__ . '/alarm.php')) return;
  if (function_exists('fastcgi_finish_request')) fastcgi_finish_request();
  require_once __DIR__ . '/alarm.php'; foreach ($SEIN as $k => $t) he_alarm($k, $t, $k === 'in' ? 0 : 21600);
});
function hb_slot() { global $db, $SEIN; $n = 0; foreach ($db['fout'] as $x) if ($x[0] > time() - 86400) $n++; if ($n >= 5) $SEIN['slot'] = 'Iemand probeert in te loggen op je dashboard. Er waren ' . $n . ' foute pogingen in 24 uur.'; }

function hb_uit($a, $code = 200) { http_response_code($code); echo json_encode($a, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE); exit; }
function hb_cfg() {
  static $r = null; if ($r !== null) return $r;
  $cfg = '/etc/happyelectra/wash-config.php'; $BACKUP_FILE = ''; $gevonden = is_readable($cfg);
  if ($gevonden) require $cfg;
  $d = !empty($BACKUP_FILE) ? dirname($BACKUP_FILE) : ''; $vast = $d !== '' && is_dir($d) && is_writable($d);
  if (!$vast) { $d = sys_get_temp_dir() . '/he_beheer'; if (!is_dir($d)) @mkdir($d, 0700, true); }
  return $r = ['dir' => $d, 'vast' => $vast, 'gevonden' => $gevonden, 'kopie' => $vast ? $BACKUP_FILE : ''];
}
function hb_vast() { return hb_cfg()['vast'] || strpos((string)getenv('HE_TG_TEST'), 'http://127.0.0.1:') === 0; } // een sleutel bewaren we alleen op de vaste plek (of in een test op onze eigen computer)
function hb_map($naam) { // zelfde plek als de andere bestanden; zonder vaste map hebben die elk hun eigen tijdelijke map
  $c = hb_cfg(); if ($c['vast']) return $c['dir'];
  return sys_get_temp_dir() . '/' . $naam;
}
function hb_schrijf($file, $db) {
  $js = json_encode($db, JSON_UNESCAPED_UNICODE); if ($js === false) return false;
  $tmp = $file . '.nieuw'; if (@file_put_contents($tmp, $js) !== strlen($js)) { @unlink($tmp); return false; }
  @chmod($tmp, 0600); return @rename($tmp, $file);
}
function hb_ip() {
  $ip = isset($_SERVER['REMOTE_ADDR']) ? (string)$_SERVER['REMOTE_ADDR'] : 'onbekend';
  if (preg_match('/^(10\.|127\.|192\.168\.|172\.(1[6-9]|2\d|3[01])\.|::1$|f[cd])/i', $ip) && !empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
    $x = array_map('trim', explode(',', (string)$_SERVER['HTTP_X_FORWARDED_FOR'])); $ip = (string)end($x);
  }
  return $ip;
}
function hb_rem($naam, $max, $sec) {
  $d = sys_get_temp_dir() . '/he_beheer_rl'; if (!is_dir($d)) @mkdir($d, 0700, true);
  $f = @fopen($d . '/' . hash('sha256', $naam) . '.txt', 'c+'); if (!$f) return false; // kan het niet tellen, dan niet toelaten
  flock($f, LOCK_EX); $nu = time(); $st = [];
  foreach (explode("\n", (string)stream_get_contents($f)) as $t) if ($t !== '' && $nu - (int)$t < $sec) $st[] = (int)$t;
  $ok = count($st) < $max; if ($ok) $st[] = $nu;
  ftruncate($f, 0); rewind($f); fwrite($f, implode("\n", $st)); flock($f, LOCK_UN); fclose($f); return $ok;
}
function hb_tekst($s, $max) { // gewone tekst, nooit html; de pagina toont alles als platte tekst
  if (!is_string($s) || strlen($s) > 20000 || !preg_match('//u', $s)) return '';
  $s = trim((string)preg_replace('/[^\P{C}\n]/u', '', str_replace("\r", '', $s)));
  return preg_match('/^.{0,' . (int)$max . '}/us', $s, $m) ? trim($m[0]) : '';
}
function hb_pw($pw) { return base64_encode(hash('sha256', $pw, true)); }
function hb_staart($file, $max) { // laatste stuk van een lang bestand, hele regels
  $n = @filesize($file); $f = $n ? @fopen($file, 'rb') : false; if (!$f) return [];
  if ($n > $max) { fseek($f, $n - $max); fgets($f); }
  $t = (string)stream_get_contents($f); fclose($f); return array_values(array_filter(explode("\n", $t)));
}

$dir = hb_cfg()['dir']; $file = $dir . '/he_beheer.json';
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['controle'])) hb_uit(['ok' => is_writable($dir), 'blijvend' => hb_cfg()['vast'], 'wachtwoord_mogelijk' => function_exists('password_hash') && function_exists('random_bytes')]);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') hb_uit(['ok' => false], 405);
// Alleen onze eigen pagina: een andere site kan deze kop niet meesturen
if (!isset($_SERVER['HTTP_X_HE_BEHEER']) || (isset($_SERVER['HTTP_SEC_FETCH_SITE']) && $_SERVER['HTTP_SEC_FETCH_SITE'] !== 'same-origin')) hb_uit(['ok' => false], 403);
$raw = file_get_contents('php://input', false, null, 0, 400001);
$in = ($raw !== false && strlen($raw) <= 400000) ? json_decode($raw, true) : null;
if (!is_array($in) || !isset($in['act']) || !is_string($in['act'])) hb_uit(['ok' => false], 400);
$act = $in['act'];

$lock = @fopen($dir . '/he_beheer.lock', 'c'); if (!$lock || !flock($lock, LOCK_EX)) hb_uit(['ok' => false, 'fout' => 'opslag'], 503);
$cur = file_exists($file) ? @file_get_contents($file) : '';
$db = $cur === '' ? [] : json_decode((string)$cur, true);
if ($cur === false || !is_array($db)) hb_uit(['ok' => false, 'fout' => 'opslag'], 503);
foreach (['som' => '', 'pw' => '', 'sess' => [], 'taken' => [], 'fout' => [], 'gezien' => [], 'in' => []] as $k => $v) if (!isset($db[$k])) $db[$k] = $v;
function hb_bewaar() { global $file, $db; if (!hb_schrijf($file, $db)) hb_uit(['ok' => false, 'fout' => 'opslag'], 503); }
foreach ($db['sess'] as $k => $t) if ($t < time() - HB_DAGEN * 86400) unset($db['sess'][$k]);

$host = strtolower((string)preg_replace('/:\d+$/', '', isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : ''));
$lokaal = in_array($host, ['localhost', '127.0.0.1'], true);
function hb_koek($v, $tot) { global $lokaal; setcookie('he_beheer', $v, ['expires' => $tot, 'path' => '/wash/', 'secure' => !$lokaal, 'httponly' => true, 'samesite' => 'Strict']); }
function hb_binnen() { global $db; $t = bin2hex(random_bytes(32)); $db['sess'][hash('sha256', $t)] = time(); if (count($db['sess']) > 10) { asort($db['sess']); $db['sess'] = array_slice($db['sess'], -10, null, true); } $db['in'][] = time(); $db['in'] = array_slice($db['in'], -30); hb_bewaar(); $GLOBALS['SEIN']['in'] = 'Er is net ingelogd op je werkplaats. Was jij dat niet? Ga naar Website, Jouw toegang, en tik op Overal uitloggen. Kies daarna een ander wachtwoord.'; hb_koek($t, time() + HB_DAGEN * 86400); }
$tok = isset($_COOKIE['he_beheer']) && is_string($_COOKIE['he_beheer']) ? hash('sha256', $_COOKIE['he_beheer']) : '';
$binnen = $tok !== '' && isset($db['sess'][$tok]);
$start = $db['som'] !== START_SOM; // startcode nog niet gebruikt

if ($act === 'status') hb_uit(['ok' => true, 'binnen' => $binnen, 'start' => $start]);
if ($act === 'start' || $act === 'in') {
  if (!hb_rem('ip|' . hb_ip(), 8, 900) || !hb_rem('allen', 300, 3600)) { $db['fout'][] = [time(), 'dicht']; $db['fout'] = array_slice($db['fout'], -300); hb_bewaar(); hb_slot(); hb_uit(['ok' => false, 'fout' => 'wacht'], 429); }
  $pw = isset($in['pw']) && is_string($in['pw']) ? $in['pw'] : '';
  $goed = false;
  if ($act === 'start') {
    $code = isset($in['code']) && is_string($in['code']) ? strtoupper((string)preg_replace('/[^A-Za-z0-9]/', '', $in['code'])) : '';
    $goed = $start && hash_equals(START_SOM, hash('sha256', 'he-code|' . $code));
    if ($goed && (strlen($pw) < 12 || strlen($pw) > 200)) hb_uit(['ok' => false, 'fout' => 'kort'], 422);
    if ($goed) { $db['pw'] = password_hash(hb_pw($pw), PASSWORD_DEFAULT); $db['som'] = START_SOM; $db['sess'] = []; }
  } else $goed = $db['pw'] !== '' && strlen($pw) <= 200 && password_verify(hb_pw($pw), $db['pw']);
  if (!$goed) { $db['fout'][] = [time(), $act]; $db['fout'] = array_slice($db['fout'], -300); hb_bewaar(); hb_slot(); hb_uit(['ok' => false, 'fout' => 'fout'], 401); }
  hb_binnen(); hb_uit(['ok' => true]);
}
if (!$binnen) hb_uit(['ok' => false, 'fout' => 'uit'], 401);
if ($act === 'uit') { unset($db['sess'][$tok]); if (!empty($in['overal'])) $db['sess'] = []; hb_bewaar(); hb_koek('', 1); hb_uit(['ok' => true]); }
if ($act === 'pw') {
  if (!hb_rem('pw', 10, 900)) hb_uit(['ok' => false, 'fout' => 'wacht'], 429);
  $oud = isset($in['oud']) && is_string($in['oud']) ? $in['oud'] : ''; $pw = isset($in['pw']) && is_string($in['pw']) ? $in['pw'] : '';
  if (!password_verify(hb_pw($oud), $db['pw'])) hb_uit(['ok' => false, 'fout' => 'fout'], 422);
  if (strlen($pw) < 12 || strlen($pw) > 200) hb_uit(['ok' => false, 'fout' => 'kort'], 422);
  $db['pw'] = password_hash(hb_pw($pw), PASSWORD_DEFAULT); $db['sess'] = [$tok => time()]; hb_bewaar(); hb_uit(['ok' => true]);
}

/* ---------- seintjes via Telegram: John plakt zelf de sleutel van zijn bot; die gaat nooit terug naar het scherm ---------- */
function hb_tg() { global $db; $g = isset($db['tg']) && is_array($db['tg']) ? $db['tg'] : []; $s = json_decode((string)@file_get_contents(hb_cfg()['dir'] . '/he_alarm.json'), true);
  return ['aan' => !empty($g['c']), 'naam' => isset($g['n']) ? $g['n'] : '', 'code' => isset($g['k']) ? $g['k'] : '', 'mis' => isset($s['mis']) && $s['mis'] > (isset($s['goed']) ? $s['goed'] : 0) ? $s['mis'] : 0]; }
if ($act === 'tg') {
  require_once __DIR__ . '/alarm.php'; $wat = isset($in['wat']) && is_string($in['wat']) ? $in['wat'] : '';
  if ($wat === 'sleutel' && !hb_vast()) hb_uit(['ok' => false, 'fout' => 'plek'], 503);
  if (!hb_rem('tg', 30, 900)) hb_uit(['ok' => false, 'fout' => 'wacht'], 429);
  if ($wat === 'uit') { unset($db['tg']); hb_bewaar(); hb_uit(['ok' => true, 'tg' => hb_tg()]); }
  if ($wat === 'sleutel') {
    $t = isset($in['t']) && is_string($in['t']) ? trim($in['t']) : ''; $q = he_tg($t, 'getMe', new stdClass);
    if (!is_array($q)) hb_uit(['ok' => false, 'fout' => preg_match('/^\d{5,12}:[A-Za-z0-9_-]{30,60}$/D', $t) ? 'tgweg' : 'tgsleutel'], 422);
    if (empty($q['ok']) || empty($q['result']['username'])) hb_uit(['ok' => false, 'fout' => 'tgsleutel'], 422);
    $db['tg'] = ['t' => $t, 'n' => preg_replace('/[^A-Za-z0-9_]/', '', (string)$q['result']['username']), 'c' => 0, 'k' => bin2hex(random_bytes(8))]; hb_bewaar(); hb_uit(['ok' => true, 'tg' => hb_tg()]);
  }
  if (empty($db['tg']['t'])) hb_uit(['ok' => false, 'fout' => 'weg'], 404);
  if ($wat === 'klaar') { // alleen wie op de knop met de geheime code tikte, wordt gekoppeld
    $q = he_tg($db['tg']['t'], 'getUpdates', ['timeout' => 0, 'allowed_updates' => ['message']]);
    if (!is_array($q)) hb_uit(['ok' => false, 'fout' => 'tgweg'], 502); if (empty($q['ok'])) hb_uit(['ok' => false, 'fout' => 'tgbezet'], 422);
    foreach (isset($q['result']) && is_array($q['result']) ? $q['result'] : [] as $m) if (!empty($db['tg']['k']) && isset($m['message']['text'], $m['message']['chat']['id'], $m['message']['chat']['type']) && $m['message']['chat']['type'] === 'private' && $m['message']['text'] === '/start ' . $db['tg']['k']) $db['tg']['c'] = $m['message']['chat']['id'];
    if (empty($db['tg']['c'])) hb_uit(['ok' => false, 'fout' => 'tgstart'], 422);
    unset($db['tg']['k']); hb_bewaar();
  }
  if ($wat !== 'klaar' && $wat !== 'test') hb_uit(['ok' => false], 400);
  $q = he_tg($db['tg']['t'], 'sendMessage', ['chat_id' => $db['tg']['c'], 'text' => 'Dit is een proefbericht van je dashboard. Je krijgt hier voortaan de alarmen van happyelectra.africa.']);
  $goed = is_array($q) && !empty($q['ok']); he_al_stand(function (&$s) use ($goed) { $s[$goed ? 'goed' : 'mis'] = time(); return true; });
  hb_uit($goed ? ['ok' => true, 'tg' => hb_tg()] : ['ok' => false, 'fout' => 'tgweg'], $goed ? 200 : 502);
}

/* ---------- Ama en Kofi op Telegram (wash/ak.php): John plakt zelf de sleutels; die gaan nooit terug naar het scherm ---------- */
function hb_ak() { require_once __DIR__ . '/ak.php'; $s = ak_stand(); $q = json_decode((string)@file_get_contents(ak_map() . '/he_ak_v.json'), true); $v = is_array($q) && isset($q['v']) ? $q['v'] : [];
  return ['model'=>ak_model(),'modellen'=>AK_MODELLEN,'zuinig'=>!empty($s['zuinig']),'kosten'=>ak_kosten(), 'aan' => !empty($s['aan']), 'naam' => isset($s['n']) ? $s['n'] : '', 'bot' => !empty($s['t']), 'ai' => !empty($s['g']), 'mis' => isset($s['mis']) ? $s['mis'] : null, 'tel' => isset($s['tel']) ? array_slice($s['tel'], -7, null, true) : new stdClass, 'v' => array_slice(array_reverse($v), 0, 200),
    'wa' => ['klaar' => !empty($s['wa']['t']), 'aan' => !empty($s['wa']['aan']), 'naam' => isset($s['wa']['n']) ? $s['wa']['n'] : '', 'nr' => isset($s['wa']['nr']) ? $s['wa']['nr'] : '', 'n' => ak_wa_teller(), 'max' => ak_wa_max($s), 'v' => isset($s['wa']['v']) ? $s['wa']['v'] : '', 'proef' => isset($s['wa']['proef']) && is_array($s['wa']['proef']) ? $s['wa']['proef'] : new stdClass]]; }
if ($act === 'ak') {
  require_once __DIR__ . '/ak.php'; $wat = isset($in['wat']) && is_string($in['wat']) ? $in['wat'] : ''; $fout = '';
  if (in_array($wat, ['bot', 'ai', 'wa'], true) && !hb_vast()) hb_uit(['ok' => false, 'fout' => 'plek'], 503);
  if (!hb_rem('ak', 40, 900)) hb_uit(['ok' => false, 'fout' => 'wacht'], 429);
  if ($wat === 'bot') {
    $t = isset($in['t']) && is_string($in['t']) ? trim($in['t']) : ''; $q = he_tg($t, 'getMe', new stdClass);
    if (!is_array($q)) hb_uit(['ok' => false, 'fout' => preg_match('/^\d{5,12}:[A-Za-z0-9_-]{30,60}$/D', $t) ? 'tgweg' : 'tgsleutel'], 422);
    if (empty($q['ok']) || empty($q['result']['username'])) hb_uit(['ok' => false, 'fout' => 'tgsleutel'], 422);
    if (isset($db['tg']['t']) && strtok($db['tg']['t'], ':') === strtok($t, ':')) hb_uit(['ok' => false, 'fout' => 'akzelfde'], 422);
    $r = ak_doe('he_ak', function (&$x) use ($t, $q) { $x['t'] = $t; $x['n'] = preg_replace('/[^A-Za-z0-9_]/', '', (string)$q['result']['username']); $x['aan'] = 0; return true; });
  } elseif ($wat === 'ai') { // proef: alleen de lijst met modellen opvragen, dat kost niets
    $g = isset($in['t']) && is_string($in['t']) ? trim($in['t']) : ''; if (!preg_match('/^[A-Za-z0-9_.-]{30,200}$/D', $g)) hb_uit(['ok' => false, 'fout' => 'aksleutel'], 422);
    $q = ak_web((ak_test('HE_AK_TEST') ?: 'https://generativelanguage.googleapis.com') . '/v1beta/models?pageSize=1', ['x-goog-api-key: ' . $g], null, 15);
    if ($q[0] !== 200) hb_uit(['ok' => false, 'fout' => $q[0] === 0 ? 'akweg' : 'aksleutel'], 422);
    $r = ak_doe('he_ak', function (&$x) use ($g) { $x['g'] = $g; return true; });
  } elseif ($wat === 'aan') {
    $s = ak_stand(); if (empty($s['t']) || empty($s['g'])) hb_uit(['ok' => false, 'fout' => 'weg'], 404); $geheim = bin2hex(random_bytes(24));
    $r = ak_doe('he_ak', function (&$x) use ($geheim) { $x['s'] = $geheim; $x['aan'] = 1; unset($x['mis']); return true; });
    if ($r) { $q = he_tg($s['t'], 'setWebhook', ['url' => 'https://happyelectra.africa/wash/ak.php', 'secret_token' => $geheim, 'allowed_updates' => ['message', 'callback_query'], 'max_connections' => 5, 'drop_pending_updates' => true]);
      if (!is_array($q) || empty($q['ok'])) { ak_doe('he_ak', function (&$x) { $x['aan'] = 0; }); hb_uit(['ok' => false, 'fout' => 'tgweg'], 502); } }
    if ($r) foreach (['','en','nl'] as $taal) {
      $bio=ak_tg('bio',$taal);
      he_tg($s['t'],'setMyDescription',['language_code'=>$taal,'description'=>$bio]);
      he_tg($s['t'],'setMyShortDescription',['language_code'=>$taal,'short_description'=>$bio]);
    }
  } elseif ($wat === 'uit' || $wat === 'wis') {
    $s = ak_stand(); if (!empty($s['t'])) he_tg($s['t'], 'deleteWebhook', ['drop_pending_updates' => true]);
    $r = ak_doe('he_ak', function (&$x) use ($wat) { $x['aan'] = 0; unset($x['s']); if ($wat === 'wis') { unset($x['t'], $x['n']); if (empty($x['wa']['t'])) unset($x['g']); } return true; }); // de sleutel van Google blijft als WhatsApp hem nog gebruikt
  } elseif ($wat === 'wa') { // WhatsApp: vier gegevens, eerst nakijken bij Meta en dan pas bewaren
    $w = []; foreach (['t', 'p', 'b', 'a'] as $k) $w[$k] = isset($in[$k]) && is_string($in[$k]) ? trim($in[$k]) : ''; $q = ak_wa_proef($w['t'], $w['p'], $w['b'], $w['a']); if ($q[0] !== '') hb_uit(['ok' => false, 'fout' => $q[0]], 422);
    $w += ['n' => $q[1], 'nr' => $q[2], 'v' => bin2hex(random_bytes(20)), 'aan' => 0, 'm' => 1000]; $r = ak_doe('he_ak', function (&$x) use ($w) { $x['wa'] = $w; return true; });
  } elseif ($wat === 'waan') {
    $s = ak_stand(); if (!ak_wa_klaar($s)) hb_uit(['ok' => false, 'fout' => 'weg'], 404); @set_time_limit(120); flock($lock, LOCK_UN); $q = ak_wa_aan($s); if ($q !== '') hb_uit(['ok' => false, 'fout' => $q], 502);
    $r = ak_doe('he_ak', function (&$x) { $x['wa']['aan'] = 1; unset($x['mis']); return true; });
  } elseif ($wat === 'wauit' || $wat === 'wawis') { // eerst zelf stoppen, dan pas afmelden bij Meta
    $s = ak_stand(); $r = ak_doe('he_ak', function (&$x) use ($wat) { if ($wat === 'wawis') unset($x['wa']); elseif (isset($x['wa'])) $x['wa']['aan'] = 0; return true; });
    if (!empty($s['wa']['t'])) ak_wa_vraag($s['wa']['t'], $s['wa']['b'] . '/subscribed_apps?method=delete', new stdClass, 10);
  } elseif ($wat === 'model') {
    $model = $in['model'] ?? null;
    if (!in_array($model, AK_MODELLEN, true)) hb_uit(['ok'=>false],400);
    $r = ak_doe('he_ak', function (&$x) use ($model) {
      $x['model'] = $model;
      return true;
    });
  } elseif ($wat === 'zuinig') {
    $aan = !empty($in['aan']);
    $r = ak_doe('he_ak', function (&$x) use ($aan) {
      $x['zuinig'] = $aan;
      return true;
    });
  } elseif ($wat === 'kostengrens') {
    $m = $in['m'] ?? null;
    if (!is_numeric($m) || $m < 0.01 || $m > 10000 || round((float)$m,2) != $m) hb_uit(['ok'=>false],400);
    $r = ak_doe('he_ak_kosten', function (&$boek) use ($m) {
      $boek['grens'] = (float)$m;
      return true;
    });
  } elseif ($wat === 'google_bedrag') {
    $m = $in['m'] ?? null;
    $maand = substr(ak_vandaag(), 0, 7);
    if ($m === '' || $m === null) {
      $r = ak_doe('he_ak_kosten', function (&$boek) use ($maand) {
        unset($boek['google'][$maand]);
        return true;
      });
    } else {
      if (!is_numeric($m) || $m < 0 || $m > 100000 || round((float)$m, 2) != $m) hb_uit(['ok' => false], 400);
      $r = ak_doe('he_ak_kosten', function (&$boek) use ($maand, $m) {
        if (!isset($boek['google']) || !is_array($boek['google'])) $boek['google'] = [];
        $boek['google'][$maand] = (float)$m;
        return true;
      });
    }
  } elseif ($wat === 'wamax') { $m = isset($in['m']) ? $in['m'] : 0; if (!in_array($m, [500, 1000, 2000, 5000], true)) hb_uit(['ok' => false], 400); $r = ak_doe('he_ak', function (&$x) use ($m) { if (isset($x['wa'])) $x['wa']['m'] = $m; return true; });
  } elseif ($wat === 'proef') { // John stelt hier zelf een vraag; niets gaat naar Telegram en niets wordt bewaard
    $s = ak_stand(); $vr = hb_tekst(isset($in['v']) ? $in['v'] : '', 600); if (empty($s['g']) || $vr === '') hb_uit(['ok' => false, 'fout' => 'weg'], 404); flock($lock, LOCK_UN); @set_time_limit(120);
    $x = ['vraag' => $vr, 'stem' => null, 'coach' => isset($in['c']) && $in['c'] === 'kofi' ? 'kofi' : 'ama', 'stijl' => 'direct', 'L' => 'nl', 'hist' => [], 'taak' => '']; $q = ak_gevaar($vr, $gt); if ($q === 'nood' || $q === 'stroom') hb_uit(['ok' => true, 'soort' => 'gevaar', 'tekst' => ak_t()[$q === 'nood' ? 'NOOD' : 'GEVAAR'][ak_taal_van($vr, $gt ?: 'nl')]]); $k = ak_kennis_voor($x, ak_hulp($x)); $a = $k === '' ? null : ak_gemini($s['g'], ak_opdracht($x, $k, '')); $a = $a === null ? ['stuk', ''] : ak_nakijk($x, $a, $k);
    hb_uit($a[0] === 'stuk' ? ['ok' => false, 'fout' => 'akweg'] : ['ok' => true, 'soort' => $a[0], 'tekst' => $a[0] === 'onbekend' ? ak_t()['ONB']['nl'] : $a[1]]);
  } elseif ($wat === 'antw' || $wat === 'vweg') { $id = isset($in['i']) && is_string($in['i']) ? $in['i'] : ''; $a = hb_tekst(isset($in['a']) ? $in['a'] : '', 1500); $vv = hb_tekst(isset($in['v']) ? $in['v'] : '', 200);
    $r = ak_doe('he_ak_v', function (&$x) use ($id, $a, $vv, $wat) { if (!isset($x['v'])) $x['v'] = [];
      if ($wat === 'antw' && $id === '') { if ($a === '' || $vv === '' || count($x['v']) > 1000) return false; $x['v'][] = ['i' => bin2hex(random_bytes(8)), 't' => time(), 'c' => '', 'l' => 'nl', 'v' => $vv, 'a' => $a]; return true; }
      foreach ($x['v'] as $j => $q) if ($q['i'] === $id) { if ($wat === 'vweg') array_splice($x['v'], $j, 1); else { $x['v'][$j]['a'] = $a; if ($vv !== '') $x['v'][$j]['v'] = $vv; } return true; } return false; });
    if ($r === false) hb_uit(['ok' => false, 'fout' => 'weg'], 404);
  } else hb_uit(['ok' => false], 400);
  if ($r === null) hb_uit(['ok' => false, 'fout' => 'opslag'], 503); hb_uit(['ok' => true, 'ak' => hb_ak()]);
}

/* ---------- Esy - Fit & Fun (opdracht 80): zonder AI, standaard uit, alleen totalen ---------- */
function hb_esy() {
  require_once __DIR__ . '/esy.php';
  $s = esy_stand();
  $st = bot_lees(ESY_STAAT);
  $t = (is_array($st) && isset($st['tellers']) && is_array($st['tellers'])) ? $st['tellers'] : [];
  $vandaag = (is_array($st) && ($st['dag'] ?? '') === gmdate('Y-m-d')) ? (int)($t['vandaag'] ?? 0) : 0;
  return [
    'bot' => !empty($s['t']),
    'naam' => (string)($s['n'] ?? ''),
    'aan' => !empty($s['aan']),
    'tellers' => [
      'totaal' => (int)($t['totaal'] ?? 0),
      'vandaag' => $vandaag,
      'nood' => (int)($t['nood'] ?? 0),
      'gezondheid' => (int)($t['gezondheid'] ?? 0)
    ]
  ];
}

if ($act === 'esy') {
  require_once __DIR__ . '/esy.php';
  if (!hb_rem('esy', 60, 900)) hb_uit(['ok' => false, 'fout' => 'wacht'], 429);
  $wat = isset($in['wat']) && is_string($in['wat']) ? $in['wat'] : '';
  $r = true;
  if ($wat === 'bot') {
    if (!hb_vast()) hb_uit(['ok' => false, 'fout' => 'plek'], 503);
    $t = isset($in['t']) && is_string($in['t']) ? trim($in['t']) : '';
    $q = he_tg($t, 'getMe', new stdClass);
    if (!is_array($q)) hb_uit(['ok' => false, 'fout' => preg_match('/^\d{5,12}:[A-Za-z0-9_-]{30,60}$/D', $t) ? 'tgweg' : 'tgsleutel'], 422);
    if (empty($q['ok']) || empty($q['result']['username'])) hb_uit(['ok' => false, 'fout' => 'tgsleutel'], 422);
    $ak = bot_lees('he_ak');
    $zu = bot_lees('he_zuri');
    if ((isset($db['tg']['t']) && strtok($db['tg']['t'], ':') === strtok($t, ':'))
        || (is_array($ak) && !empty($ak['t']) && strtok($ak['t'], ':') === strtok($t, ':'))
        || (is_array($zu) && !empty($zu['t']) && strtok($zu['t'], ':') === strtok($t, ':'))) {
      hb_uit(['ok' => false, 'fout' => 'akzelfde'], 422);
    }
    $r = bot_bestand(ESY_CONFIG, function (&$x) use ($t, $q) {
      $x['t'] = $t;
      $x['n'] = preg_replace('/[^A-Za-z0-9_]/', '', (string)$q['result']['username']);
      $x['aan'] = 0; // standaard UIT
      return true;
    });
  } elseif ($wat === 'aan') {
    $s = esy_stand();
    if (empty($s['t'])) hb_uit(['ok' => false, 'fout' => 'weg'], 404);
    $geheim = bin2hex(random_bytes(24));
    $r = bot_bestand(ESY_CONFIG, function (&$x) use ($geheim) { $x['s'] = $geheim; $x['aan'] = 1; return true; });
    if ($r) {
      $q = he_tg($s['t'], 'setWebhook', ['url' => 'https://happyelectra.africa/wash/esy.php', 'secret_token' => $geheim, 'allowed_updates' => ['message', 'callback_query'], 'max_connections' => 5, 'drop_pending_updates' => true]);
      if (!is_array($q) || empty($q['ok'])) {
        bot_bestand(ESY_CONFIG, function (&$x) { $x['aan'] = 0; });
        hb_uit(['ok' => false, 'fout' => 'tgweg'], 502);
      }
    }
  } elseif ($wat === 'uit' || $wat === 'wis_bot') {
    $s = esy_stand();
    if (!empty($s['t'])) he_tg($s['t'], 'deleteWebhook', ['drop_pending_updates' => true]);
    $r = bot_bestand(ESY_CONFIG, function (&$x) use ($wat) {
      $x['aan'] = 0;
      unset($x['s']);
      if ($wat === 'wis_bot') unset($x['t'], $x['n']);
      return true;
    });
  } else {
    hb_uit(['ok' => false, 'fout' => 'wat'], 400);
  }
  if ($r === null) hb_uit(['ok' => false, 'fout' => 'vol'], 503);
  hb_uit(['ok' => true, 'esy' => hb_esy()]);
}

/* ---------- Zuri (opdracht 68): werkbot zonder AI, standaard uit, sleutel nooit terug in beeld ---------- */
function hb_zuri() {
  require_once __DIR__ . '/zuri.php';
  $s = zuri_stand();
  $m = bot_mensen_stand();
  $stedenData = bot_steden()['steden'];
  $meta = zuri_taken_meta();
  $steden = [];
  $openTaken = [];
  foreach ($stedenData as $k => $st) {
    $steden[] = ['key' => $k, 'naam' => $st['naam']];
    $openTaken[$k] = [];
    foreach (bot_open_taken($k) as $tk) {
      $info = bot_taak_info($k, $tk);
      $openTaken[$k][] = [
        'code' => $tk,
        'titel' => isset($meta[$tk]['titel']['nl']) ? $meta[$tk]['titel']['nl'] : $tk,
        'minuten' => $info ? $info['minuten_tekst'] : '',
        'bedrag' => $info ? $info['bedrag_tekst'] : ''
      ];
    }
  }
  $mensen = [];
  if (is_array($m) && !empty($m['mensen'])) {
    foreach ($m['mensen'] as $chat => $p) {
      if (!is_array($p)) continue;
      $tk = (string)($p['taak'] ?? '');
      $tot = $tk !== '' && isset($meta[$tk]['stappen']['nl']) ? count($meta[$tk]['stappen']['nl']) : 0;
      $mensen[] = [
        'chat' => (string)$chat,
        'naam' => (string)($p['naam'] ?? ''),
        'stad' => (string)($p['stad'] ?? ''),
        'taal' => (string)($p['taal'] ?? 'en'),
        'rol' => (string)($p['rol'] ?? ''),
        'kofi_rol' => (string)($p['kofi_rol'] ?? 'junior'),
        'pauze' => !empty($p['pauze']),
        'gepauzeerd_door' => (string)($p['gepauzeerd_door'] ?? ''),
        'datum' => (int)($p['datum'] ?? 0),
        'contact' => (int)($p['contact'] ?? 0),
        'taak' => $tk,
        'gedaan' => isset($p['stappen']) && is_array($p['stappen']) ? count($p['stappen']) : 0,
        'totaal' => $tot,
        'herinneringen' => (int)($p['herinnering']['aantal'] ?? 0)
      ];
    }
  }
  $uitnodigingen = [];
  $nu = time();
  if (is_array($m) && !empty($m['uitnodigingen'])) {
    foreach ($m['uitnodigingen'] as $code => $u) {
      if (!is_array($u) || (int)($u['vervalt'] ?? 0) < $nu) continue;
      $uitnodigingen[] = [
        'code' => (string)$code,
        'naam' => (string)($u['naam'] ?? ''),
        'stad' => (string)($u['stad'] ?? ''),
        'taal' => (string)($u['taal'] ?? 'en'),
        'rol' => (string)($u['rol'] ?? ''),
        'vervalt' => (int)($u['vervalt'] ?? 0),
        'link' => !empty($s['n']) ? 'https://t.me/' . $s['n'] . '?start=' . $code : ''
      ];
    }
  }
  return [
    'aan' => !empty($s['aan']),
    'bezoekers_aan' => !empty($s['bezoekers_aan']),
    'bezoekers_totalen' => zuri_bezoek_totalen(),
    'ai_aan' => !empty($s['ai_aan']),
    'ai_sleutel' => zuri_ai_sleutel() !== '',
    'ai_model' => ZURI_AI_MODEL,
    'ai_dag_max' => ZURI_AI_DAG_MAX,
    'ai_kosten' => zuri_kosten(),
    'proef_schatting' => zuri_proef_kosten_schatting(),
    'bot' => !empty($s['t']),
    'naam' => isset($s['n']) ? (string)$s['n'] : '',
    'mensen' => $mensen,
    'uitnodigingen' => $uitnodigingen,
    'steden' => $steden,
    'open_taken' => $openTaken,
    'rollen' => BOT_ZURI_ROLLEN,
    'onbekend_tellers' => zuri_onbekend_tellers()
  ];
}

if ($act === 'film_stem') {
  require_once __DIR__ . '/film_stem.php';
  if (!hb_rem('film_stem', 120, 900)) hb_uit(['ok' => false, 'fout' => 'wacht'], 429);
  $wat = isset($in['wat']) && is_string($in['wat']) ? $in['wat'] : '';
  $film = isset($in['film']) && is_string($in['film']) ? $in['film'] : 'wasmachine';
  $taal = isset($in['taal']) && is_string($in['taal']) ? $in['taal'] : 'nl';
  if ($wat === 'status') hb_uit(['ok' => true, 'film_stem' => film_stem_status($film)]);
  if ($wat === 'kies_stem') {
    $res = film_stem_kies($film, $taal, isset($in['stem']) && is_string($in['stem']) ? $in['stem'] : '');
    hb_uit($res, !empty($res['ok']) ? 200 : 422);
  }
  if ($wat === 'proef') {
    @set_time_limit(90); flock($lock, LOCK_UN);
    $stem = isset($in['stem']) && is_string($in['stem']) ? $in['stem'] : '';
    $tekst = isset($in['tekst']) && is_string($in['tekst']) ? $in['tekst'] : '';
    $res = film_stem_maak($taal, $stem, $tekst);
    hb_uit($res, !empty($res['ok']) ? 200 : 422);
  }
  if ($wat === 'keur_goed') {
    if (!hb_vast()) hb_uit(['ok' => false, 'fout' => 'plek'], 503);
    $zin = isset($in['zin']) ? (int)$in['zin'] : 0;
    $b64 = isset($in['data']) && is_string($in['data']) ? $in['data'] : '';
    $stem = isset($in['stem']) && is_string($in['stem']) ? $in['stem'] : '';
    $res = film_stem_keur_goed($film, $taal, $zin, $b64, $stem);
    hb_uit($res, !empty($res['ok']) ? 200 : 422);
  }
  if ($wat === 'wis_zin') {
    $zin = isset($in['zin']) ? (int)$in['zin'] : 0;
    $res = film_stem_wis_zin($film, $taal, $zin);
    hb_uit($res, !empty($res['ok']) ? 200 : 422);
  }
  hb_uit(['ok' => false, 'fout' => 'fout'], 400);
}

if ($act === 'zuri') {
  require_once __DIR__ . '/zuri.php';
  if (!hb_rem('zuri', 60, 900)) hb_uit(['ok' => false, 'fout' => 'wacht'], 429);
  $wat = isset($in['wat']) && is_string($in['wat']) ? $in['wat'] : '';
  $r = true;
  if ($wat === 'bot') {
    if (!hb_vast()) hb_uit(['ok' => false, 'fout' => 'plek'], 503);
    $t = isset($in['t']) && is_string($in['t']) ? trim($in['t']) : '';
    $q = he_tg($t, 'getMe', new stdClass);
    if (!is_array($q)) hb_uit(['ok' => false, 'fout' => preg_match('/^\d{5,12}:[A-Za-z0-9_-]{30,60}$/D', $t) ? 'tgweg' : 'tgsleutel'], 422);
    if (empty($q['ok']) || empty($q['result']['username'])) hb_uit(['ok' => false, 'fout' => 'tgsleutel'], 422);
    $ak = bot_lees('he_ak');
    if ((isset($db['tg']['t']) && strtok($db['tg']['t'], ':') === strtok($t, ':')) || (is_array($ak) && !empty($ak['t']) && strtok($ak['t'], ':') === strtok($t, ':'))) {
      hb_uit(['ok' => false, 'fout' => 'akzelfde'], 422);
    }
    $r = bot_bestand(ZURI_CONFIG, function (&$x) use ($t, $q) {
      $x['t'] = $t;
      $x['n'] = preg_replace('/[^A-Za-z0-9_]/', '', (string)$q['result']['username']);
      $x['aan'] = 0; // standaard UIT
      return true;
    });
  } elseif ($wat === 'aan') {
    $s = zuri_stand();
    if (empty($s['t'])) hb_uit(['ok' => false, 'fout' => 'weg'], 404);
    $geheim = bin2hex(random_bytes(24));
    $r = bot_bestand(ZURI_CONFIG, function (&$x) use ($geheim) { $x['s'] = $geheim; $x['aan'] = 1; return true; });
    if ($r) {
      $q = he_tg($s['t'], 'setWebhook', ['url' => 'https://happyelectra.africa/wash/zuri.php', 'secret_token' => $geheim, 'allowed_updates' => ['message', 'callback_query'], 'max_connections' => 5, 'drop_pending_updates' => true]);
      if (!is_array($q) || empty($q['ok'])) {
        bot_bestand(ZURI_CONFIG, function (&$x) { $x['aan'] = 0; });
        hb_uit(['ok' => false, 'fout' => 'tgweg'], 502);
      }
    }
  } elseif ($wat === 'uit' || $wat === 'wis_bot') {
    $s = zuri_stand();
    if (!empty($s['t'])) he_tg($s['t'], 'deleteWebhook', ['drop_pending_updates' => true]);
    $r = bot_bestand(ZURI_CONFIG, function (&$x) use ($wat) {
      $x['aan'] = 0;
      unset($x['s']);
      if ($wat === 'wis_bot') unset($x['t'], $x['n']);
      return true;
    });
  } elseif ($wat === 'nodig') {
    $naam = hb_tekst(isset($in['naam']) ? $in['naam'] : '', 40);
    $stad = isset($in['stad']) && is_string($in['stad']) ? $in['stad'] : '';
    $taal = isset($in['taal']) && is_string($in['taal']) ? $in['taal'] : 'en';
    $rol = isset($in['rol']) && is_string($in['rol']) ? $in['rol'] : 'data_collector';
    $item = bot_mensen_uitnodiging_maak($naam, $stad, $taal, $rol);
    if ($item === false) hb_uit(['ok' => false, 'fout' => 'leeg'], 422);
    if ($item === null) hb_uit(['ok' => false, 'fout' => 'opslag'], 503);
    $s = zuri_stand();
    $link = !empty($s['n']) ? 'https://t.me/' . $s['n'] . '?start=' . $item['code'] : '';
    hb_uit(['ok' => true, 'link' => $link, 'code' => $item['code'], 'zuri' => hb_zuri()]);
  } elseif ($wat === 'trek_in') {
    $code = isset($in['code']) && is_string($in['code']) ? $in['code'] : '';
    $r = bot_mensen_uitnodiging_trek_in($code);
    if ($r === false) hb_uit(['ok' => false, 'fout' => 'weg'], 404);
  } elseif ($wat === 'rol') {
    $chat = isset($in['chat']) && is_scalar($in['chat']) ? (string)$in['chat'] : '';
    $rol = isset($in['rol']) && is_string($in['rol']) ? $in['rol'] : '';
    $r = bot_mensen_zet_rol($chat, $rol);
    if ($r === false) hb_uit(['ok' => false, 'fout' => 'weg'], 404);
  } elseif ($wat === 'kofi_rol') {
    require_once __DIR__ . '/kofi_rollen.php';
    $chat = isset($in['chat']) && is_scalar($in['chat']) ? (string)$in['chat'] : '';
    $krol = isset($in['kofi_rol']) && is_string($in['kofi_rol']) ? $in['kofi_rol'] : 'junior';
    $r = kofi_zet_rol($chat, $krol);
    if ($r === false) hb_uit(['ok' => false, 'fout' => 'weg'], 404);
  } elseif ($wat === 'pauze') {
    $chat = isset($in['chat']) && is_scalar($in['chat']) ? (string)$in['chat'] : '';
    $pauze = !empty($in['pauze']);
    $r = bot_mensen_zet_pauze($chat, $pauze, 'john');
    if ($r === false) hb_uit(['ok' => false, 'fout' => 'weg'], 404);
  } elseif ($wat === 'taak') {
    $chat = isset($in['chat']) && is_scalar($in['chat']) ? (string)$in['chat'] : '';
    $taak = isset($in['taak']) && is_string($in['taak']) ? $in['taak'] : '';
    $r = bot_mensen_zet_taak($chat, $taak);
    if ($r === false) hb_uit(['ok' => false, 'fout' => 'weg'], 404);
    if ($r === true && $taak !== '') {
      require_once __DIR__ . '/zuri.php';
      zuri_taak_meldingen(null, $chat);
    }
  } elseif ($wat === 'ai_aan') {
    if (zuri_ai_sleutel() === '') hb_uit(['ok' => false, 'fout' => 'weg'], 404);
    $r = bot_bestand(ZURI_CONFIG, function (&$x) { $x['ai_aan'] = 1; return true; });
  } elseif ($wat === 'ai_uit') {
    $r = bot_bestand(ZURI_CONFIG, function (&$x) { $x['ai_aan'] = 0; return true; });
  } elseif ($wat === 'bezoekers_aan') {
    $r = bot_bestand(ZURI_CONFIG, function (&$x) { $x['bezoekers_aan'] = 1; return true; });
  } elseif ($wat === 'bezoekers_uit') {
    $r = bot_bestand(ZURI_CONFIG, function (&$x) { $x['bezoekers_aan'] = 0; return true; });
  } elseif ($wat === 'proef') {
    $pr = zuri_proef_draai();
    if (empty($pr['ok'])) hb_uit($pr, 404);
    hb_uit(['ok' => true, 'proef' => $pr, 'zuri' => hb_zuri()]);
  } elseif ($wat === 'wis_mens') {
    $chat = isset($in['chat']) && is_scalar($in['chat']) ? (string)$in['chat'] : '';
    $r = bot_mensen_wis($chat);
    if ($r === false) hb_uit(['ok' => false, 'fout' => 'weg'], 404);
  } else {
    hb_uit(['ok' => false], 400);
  }
  if ($r === null) hb_uit(['ok' => false, 'fout' => 'opslag'], 503);
  hb_uit(['ok' => true, 'zuri' => hb_zuri()]);
}

/* ---------- taken ---------- */
function hb_taak($x, $oud = null) {
  $t = hb_tekst(isset($x['t']) ? $x['t'] : '', 140); if ($t === '') return null;
  $kies = function ($k, $l, $d) use ($x) { return isset($x[$k]) && in_array($x[$k], $l, true) ? $x[$k] : $d; };
  $s = $kies('s', [0, 1, 2], 0); $nu = time();
  return ['i' => $oud ? $oud['i'] : bin2hex(random_bytes(6)), 't' => $t, 'u' => hb_tekst(isset($x['u']) ? $x['u'] : '', 800), 'w' => $kies('w', ['john', 'samen', 'claude', 'dc', 'bouwer', 'anders'], 'john'),
    'h' => $kies('h', ['veilig', 'site', 'veld', 'bouw', 'anders'], 'anders'), 'p' => $kies('p', [0, 1, 2], 1), 'f' => $kies('f', [0, 1], 0), 's' => $s, 'm' => $oud ? $oud['m'] : $nu, 'k' => $s === 2 ? ($oud && $oud['s'] === 2 ? $oud['k'] : $nu) : 0,
    'r' => $oud && isset($oud['r']) ? (int)$oud['r'] : 0, 'c' => $oud && isset($oud['c']) ? (string)$oud['c'] : '', 'z' => $oud && !empty($oud['z']) ? 1 : 0];
}
if ($act === 'taak') {
  $id = isset($in['i']) && is_string($in['i']) ? $in['i'] : ''; $x = isset($in['taak']) && is_array($in['taak']) ? $in['taak'] : []; $n = -1;
  foreach ($db['taken'] as $j => $q) if ($q['i'] === $id) $n = $j;
  if ($id !== '' && $n < 0) hb_uit(['ok' => false, 'fout' => 'weg'], 404);
  if (!empty($in['weg'])) { if ($n >= 0) array_splice($db['taken'], $n, 1); }
  else { $q = hb_taak($n >= 0 ? $x + $db['taken'][$n] : $x, $n >= 0 ? $db['taken'][$n] : null); if (!$q) hb_uit(['ok' => false, 'fout' => 'leeg'], 422); if ($n >= 0 && $q['p'] !== $db['taken'][$n]['p']) $q['z'] = 1; if ($n >= 0) $db['taken'][$n] = $q; elseif (count($db['taken']) < 1000) $db['taken'][] = $q; else hb_uit(['ok' => false, 'fout' => 'vol'], 422); }
  hb_bewaar(); hb_uit(['ok' => true, 'taken' => $db['taken']]);
}
if ($act === 'taken') { // meer tegelijk; een taak met dezelfde titel komt er niet dubbel in
  $al = []; foreach ($db['taken'] as $q) $al[$q['t']] = 1; $n = 0;
  foreach (array_slice(isset($in['lijst']) && is_array($in['lijst']) ? array_values($in['lijst']) : [], 0, 300) as $x) { $q = is_array($x) ? hb_taak($x) : null; if ($q && !isset($al[$q['t']]) && count($db['taken']) < 1000) { $db['taken'][] = $q; $al[$q['t']] = 1; $n++; } }
  hb_bewaar(); hb_uit(['ok' => true, 'erbij' => $n, 'taken' => $db['taken']]);
}
/* ---------- teksten nakijken en de kring (0.331, John 23-12) ---------- */
foreach (['nk', 'kring'] as $k) if (!isset($db[$k]) || !is_array($db[$k])) $db[$k] = [];
if ($act === 'nakijk') { // per tekst: goed, of een betere tekst
  $id = isset($in['i']) && is_string($in['i']) && preg_match('/^[a-z0-9-]{1,30}$/D', $in['i']) ? $in['i'] : ''; $s = isset($in['s']) && in_array($in['s'], ['goed', 'anders', 'weg'], true) ? $in['s'] : ''; $x = hb_tekst(isset($in['x']) ? $in['x'] : '', 600);
  if ($id === '' || $s === '' || ($s !== 'weg' && !isset($db['nk'][$id]) && count($db['nk']) >= 500)) hb_uit(['ok' => false], 400);
  if ($s === 'anders' && $x === '') hb_uit(['ok' => false, 'fout' => 'leeg'], 422);
  if ($s === 'weg') unset($db['nk'][$id]); else $db['nk'][$id] = ['s' => $s, 'x' => $s === 'anders' ? $x : '', 't' => time()];
  hb_bewaar(); hb_uit(['ok' => true, 'nk' => $db['nk'] ?: new stdClass]);
}
if ($act === 'kring') { // stap 0: ging mis, 1: passen we aan, 2: kijken of het helpt, 3: het hielp
  $id = isset($in['i']) && is_string($in['i']) ? $in['i'] : ''; $n = -1; foreach ($db['kring'] as $j => $q) if ($q['i'] === $id) $n = $j;
  if ($id !== '' && $n < 0) hb_uit(['ok' => false, 'fout' => 'weg'], 404);
  if (!empty($in['weg'])) { if ($n >= 0) array_splice($db['kring'], $n, 1); }
  elseif ($n < 0) { $t = hb_tekst(isset($in['t']) ? $in['t'] : '', 300); if ($t === '') hb_uit(['ok' => false, 'fout' => 'leeg'], 422); if (count($db['kring']) >= 300) hb_uit(['ok' => false], 400); $db['kring'][] = ['i' => bin2hex(random_bytes(6)), 't' => $t, 's' => 0, 'r' => 1, 'm' => time(), 'd' => time()]; }
  else { $s = isset($in['s']) && in_array($in['s'], [0, 1, 2, 3], true) ? $in['s'] : null; if ($s === null) hb_uit(['ok' => false], 400); if ($db['kring'][$n]['s'] === 2 && $s === 1) $db['kring'][$n]['r']++; $db['kring'][$n]['s'] = $s; $db['kring'][$n]['d'] = time(); }
  hb_bewaar(); hb_uit(['ok' => true, 'kring' => $db['kring']]);
}
/* ---------- open taken, vergelijken en afspraken (0.338, John 23-12) ---------- */
if (!isset($db['wl']) || !is_array($db['wl'])) $db['wl'] = [];
if ($act === 'wl') { // lijst met tikken, ook tikken die zonder internet zijn gedaan; de nieuwste telt
  foreach (array_slice(isset($in['l']) && is_array($in['l']) ? array_values($in['l']) : [], 0, 200) as $x) {
    if (!is_array($x) || !isset($x['i'], $x['s'], $x['t']) || !is_string($x['i']) || !preg_match('/^[tvcp]-[a-z0-9]{1,20}$/D', $x['i']) || !in_array($x['s'], ['klaar', 'nieuw', 'oud', 'beide', 'gelijk', 'anders', 'ja', 'meer', 'minder', 'alles', 'weg'], true) || !is_int($x['t'])) continue;
    $t = min($x['t'], time()); if (isset($db['wl'][$x['i']]) && $db['wl'][$x['i']]['t'] > $t) continue; if (!isset($db['wl'][$x['i']]) && count($db['wl']) >= 600) continue;
    $n = hb_tekst(isset($x['x']) ? $x['x'] : '', 400); if ($x['s'] === 'anders' && $n === '') continue;
    $db['wl'][$x['i']] = ['s' => $x['s'], 'x' => $x['s'] === 'anders' ? $n : '', 't' => $t]; }
  hb_bewaar(); hb_uit(['ok' => true, 'wl' => $db['wl'] ?: new stdClass]);
}
if ($act === 'gezien') { $id = isset($in['i']) && is_string($in['i']) && preg_match('/^[0-9a-f]{16}$/D', $in['i']) ? $in['i'] : ''; if ($id === '') hb_uit(['ok' => false], 400);
  $db['gezien'] = array_values(array_diff($db['gezien'], [$id])); if (!empty($in['aan'])) $db['gezien'][] = $id; $db['gezien'] = array_slice($db['gezien'], -3000); hb_bewaar(); hb_uit(['ok' => true]); }

/* ---------- antwoorden van bezoekers (reservekopie op de server) ---------- */
function hb_antw() {
  $uit = []; $nr = 0; $k = hb_cfg()['kopie']; if ($k === '') return $uit;
  foreach (hb_staart($k, 3000000) as $l) {
    $r = json_decode($l, true); if (!is_array($r) || !isset($r['items']) || !is_array($r['items'])) continue;
    foreach ($r['items'] as $it) { if (!is_array($it)) continue;
      $id = substr(hash('sha256', (isset($it['id']) && is_string($it['id']) ? $it['id'] : json_encode($it)) . '|' . (isset($it['start']) && is_string($it['start']) ? $it['start'] : '')), 0, 16); $g = !isset($r['naar_sheet']) || $r['naar_sheet'];
      if (isset($uit[$id]) && !$g) continue; // zelfde antwoord, tweede poging
      unset($uit[$id]); $uit[$id] = ['i' => $id, 't' => strtotime(isset($r['ontvangen']) ? (string)$r['ontvangen'] : '') ?: 0, 'sheet' => (bool)$g, 'it' => $it]; }
  }
  return $uit;
}
if ($act === 'antwoord') { $a = hb_antw(); $id = isset($in['i']) && is_string($in['i']) ? $in['i'] : ''; hb_uit(isset($a[$id]) ? ['ok' => true, 'it' => $a[$id]['it']] : ['ok' => false, 'fout' => 'weg'], isset($a[$id]) ? 200 : 404); }

/* ---------- hardlopers: meldingen afhandelen ---------- */
$hd = hb_map('he_runners'); $hf = $hd . '/he_runners.json';
if ($act === 'melding') {
  $l2 = @fopen($hd . '/he_runners.lock', 'c'); if (!$l2 || !flock($l2, LOCK_EX)) hb_uit(['ok' => false, 'fout' => 'opslag'], 503);
  $h = json_decode((string)@file_get_contents($hf), true); if (!is_array($h) || !isset($h['p'], $h['m'])) hb_uit(['ok' => false, 'fout' => 'weg'], 404);
  $id = isset($in['i']) && is_string($in['i']) ? $in['i'] : ''; $wat = isset($in['wat']) && is_string($in['wat']) ? $in['wat'] : ''; $m = null;
  if ($wat === 'groepweg' || $wat === 'groepnaam') { // trainersgroep weghalen of de naam verbergen
    if (!isset($h['t'][$id])) hb_uit(['ok' => false, 'fout' => 'weg'], 404);
    if ($wat === 'groepnaam') $h['t'][$id]['n'] = 'Hardloopgroep';
    else { foreach ($h['p'] as $k => $u) if (isset($u['gt']) && $u['gt'] === $id) { foreach ($h['g'] as $w => $x) unset($h['g'][$w][$k]); if (!empty($u['los'])) unset($h['p'][$k]); else unset($h['p'][$k]['gt']); } unset($h['t'][$id]); }
    if (!hb_schrijf($hf, $h)) hb_uit(['ok' => false, 'fout' => 'opslag'], 503); flock($l2, LOCK_UN); fclose($l2); $act = 'overzicht';
  } else {
  foreach ($h['m'] as $x) if ($x['i'] === $id) $m = $x;
  if (!$m || !in_array($wat, ['goed', 'uit', 'naam', 'weg'], true)) hb_uit(['ok' => false, 'fout' => 'weg'], 404);
  $k = $m['k'];
  if ($wat === 'goed' && isset($h['p'][$k])) unset($h['p'][$k]['uit']);
  if ($wat === 'uit' && isset($h['p'][$k])) $h['p'][$k]['uit'] = $m['w'];
  if ($wat === 'naam' && isset($h['p'][$k])) { $h['p'][$k]['nb'] = $h['p'][$k]['n']; $h['p'][$k]['n'] = 'Loper'; }
  if ($wat === 'weg') { unset($h['p'][$k]); foreach (isset($h['g']) ? $h['g'] : [] as $w => $x) unset($h['g'][$w][$k]); $h['blok'][$k] = 1; }
  foreach ($h['m'] as $j => $x) if ($x['k'] === $k && ($wat === 'weg' || $x['w'] === $m['w'])) { $h['m'][$j]['s'] = 1; $h['m'][$j]['wat'] = $wat; }
  if (!hb_schrijf($hf, $h)) hb_uit(['ok' => false, 'fout' => 'opslag'], 503);
  flock($l2, LOCK_UN); fclose($l2); $act = 'overzicht';
  }
}

if ($act === 'maan') { // €10 per nieuwe maan: per land aan of uit, uitslag bevestigen, betaald aanvinken
  require_once __DIR__ . '/maan.php';
  $l2 = @fopen($hd . '/he_runners.lock', 'c'); if (!$l2 || !flock($l2, LOCK_EX)) hb_uit(['ok' => false, 'fout' => 'opslag'], 503);
  $h = is_file($hf) ? json_decode((string)@file_get_contents($hf), true) : ['v' => 1, 'p' => [], 'm' => [], 't' => [], 'g' => []]; if (!is_array($h) || !isset($h['p'])) hb_uit(['ok' => false, 'fout' => 'opslag'], 503);
  if (!isset($h['t'])) $h['t'] = []; hm_ronde($h, hm_vandaag()); if (!hm_bdoe($h, $in)) hb_uit(['ok' => false, 'fout' => 'weg'], 404); hm_ronde($h, hm_vandaag());
  if (!hb_schrijf($hf, $h)) hb_uit(['ok' => false, 'fout' => 'opslag'], 503); flock($l2, LOCK_UN); fclose($l2); $act = 'overzicht';
}

if ($act === 'feedback') { // bekeken, terugzetten of weg
  $fd = hb_map('he_feedback'); $ff = $fd . '/he_feedback.json'; $l3 = @fopen($fd . '/he_feedback.lock', 'c'); if (!$l3 || !flock($l3, LOCK_EX)) hb_uit(['ok' => false, 'fout' => 'opslag'], 503);
  $q = json_decode((string)@file_get_contents($ff), true); $id = isset($in['i']) && is_string($in['i']) ? $in['i'] : ''; $wat = isset($in['wat']) && is_string($in['wat']) ? $in['wat'] : ''; $n = -1;
  if (is_array($q) && isset($q['f'])) foreach ($q['f'] as $j => $x) if ($x['i'] === $id) $n = $j;
  if ($n < 0 || !in_array($wat, ['gezien', 'nieuw', 'weg'], true)) hb_uit(['ok' => false, 'fout' => 'weg'], 404);
  if ($wat === 'weg') array_splice($q['f'], $n, 1); else $q['f'][$n]['g'] = $wat === 'gezien' ? 1 : 0;
  if (!hb_schrijf($ff, $q)) hb_uit(['ok' => false, 'fout' => 'opslag'], 503); flock($l3, LOCK_UN); fclose($l3); $act = 'overzicht';
}

if ($act === 'verhaal') { // zin van een bezoeker goedkeuren, gelezen, terugzetten of weg
  require_once __DIR__ . '/verhaal.php'; $id = isset($in['i']) && is_string($in['i']) ? $in['i'] : ''; $wat = isset($in['wat']) && is_string($in['wat']) ? $in['wat'] : '';
  if (!preg_match('/^[0-9a-f]{16}$/D', $id) || !in_array($wat, ['goed', 'gezien', 'nieuw', 'weg'], true)) hb_uit(['ok' => false, 'fout' => 'weg'], 404);
  if (!hv_bdoe($id, $wat)) hb_uit(['ok' => false, 'fout' => 'opslag'], 503); $act = 'overzicht';
}

if ($act === 'post_reactie') { // reactie bij een post goedkeuren of weghalen (ook zichtbare reacties kunnen later weg)
  require_once __DIR__ . '/posts.php'; $id = isset($in['i']) && is_string($in['i']) ? $in['i'] : ''; $wat = isset($in['wat']) && is_string($in['wat']) ? $in['wat'] : '';
  if (!preg_match('/^[0-9a-f]{16}$/D', $id) || !in_array($wat, ['goed', 'weg'], true)) hb_uit(['ok' => false, 'fout' => 'weg'], 404);
  if (!hp_bdoe($id, $wat)) hb_uit(['ok' => false, 'fout' => 'opslag'], 503); $act = 'overzicht';
}

if ($act === 'ak_proef') { // automatische proef voor Ama en Kofi (alleen na inloggen, aparte opslag)
  require_once __DIR__ . '/ak_proef.php';
  $wat = isset($in['wat']) && is_string($in['wat']) ? $in['wat'] : '';
  flock($lock, LOCK_UN);
  ignore_user_abort(true); // wacht de browser niet meer, dan maken we deze stap toch af
  @set_time_limit(240);
  if ($wat === 'status') hb_uit(['ok' => true, 'akp' => akp_status()]);
  if ($wat === 'start') {
    $m = $in['modus'] ?? 'snel';
    $z = array_key_exists('zuinig', $in) ? !empty($in['zuinig']) : !empty(ak_stand()['zuinig']);
    $r = akp_start($m, $in['model'] ?? ak_model(), $z);
    hb_uit($r, !empty($r['ok']) ? 200 : 422);
  }
  if ($wat === 'stap') {
    $id = isset($in['id']) && is_string($in['id']) && preg_match('/^[0-9a-f]{12}$/D', $in['id']) ? $in['id'] : '';
    if ($id === '') hb_uit(['ok' => false, 'fout' => 'weg'], 400);
    $r = akp_stap($id);
    hb_uit($r, !empty($r['ok']) ? 200 : 422);
  }
  if ($wat === 'stop') hb_uit(akp_stop());
  if ($wat === 'drie') {
    $id = isset($in['id']) && is_string($in['id']) && preg_match('/^[a-z0-9-]{2,12}$/D', $in['id']) ? $in['id'] : '';
    $so = isset($in['soort']) && is_string($in['soort']) ? $in['soort'] : 'ama_warm';
    if ($id === '') hb_uit(['ok' => false, 'fout' => 'weg'], 400);
    $r = akp_drie($id, $so);
    hb_uit($r, !empty($r['ok']) ? 200 : 422);
  }
  hb_uit(['ok' => false], 400);
}

/* ---------- controle: zijn de bestanden op de server dezelfde als in onze code? ---------- */
if ($act === 'bestanden') { $r = dirname(__DIR__); $uit = [];
  foreach (['index.html', '3d.html', 'sw.js', 'rekenhart.js', 'teller.js', 'lifestyle/index.html', 'runners/index.html', 'beheer/index.html', 'wash/ontvang.php', 'wash/foto.php', 'wash/scores.php', 'wash/teller.php', 'wash/runners.php', 'wash/beheer.php', 'wash/alarm.php', 'wash/feedback.php', 'wash/ak.php', 'wash/ak_proef.php', 'wash/ak_wa.php', 'wash/ak_start.php', 'wash/ak_tekst.json', 'wash/producten.php', 'wash/woorden.php', 'wash/stem.php', 'wash/werklijst.php', 'wash/verhaal.php', 'wash/posts.php', 'verhaal.js', 'wash/maan.php', 'feedback.js'] as $f) $uit[$f] = is_file($r . '/' . $f) ? hash_file('sha256', $r . '/' . $f) : '';
  $extra = []; foreach (array_merge((array)glob($r . '/*.php'), (array)glob($r . '/wash/*'), (array)glob($r . '/img/*.php'), (array)glob($r . '/runners/*.php'), (array)glob($r . '/beheer/*.php')) as $f) { $n = substr($f, strlen($r) + 1); if (!isset($uit[$n])) $extra[] = $n; }
  hb_uit(['ok' => true, 'som' => $uit, 'extra' => array_slice($extra, 0, 20)]); }

if ($act !== 'overzicht') hb_uit(['ok' => false], 400);
/* Taken die John in de chat vroeg. Elke taak komt er precies één keer in, ook als hij hem later afvinkt of wist. Zet hier nooit namen of geheimen: deze code is openbaar. */
$VAST = ['raadsels' => ['t' => 'Raadsels van Solar Beat bekijken', 'u' => 'Open happyelectra.africa/#relax en kies Solar Beat. Kijk of de toon klopt voor 15 tot 30 jaar. Geef per raadsel door wat anders moet.', 'w' => 'john', 'h' => 'site', 'p' => 0, 's' => 0],
  'telegram' => ['t' => 'Alarmen via Telegram instellen', 'u' => 'Ga naar Website, dan Alarmen op je telefoon, en tik op Stel Telegram in. Het duurt ongeveer 3 minuten. Stuur daarna een proefbericht.', 'w' => 'john', 'h' => 'site', 'p' => 0, 's' => 0],
  'loopgroepen' => ['t' => 'Hardloopgroepen benaderen: in elk land één groep', 'u' => 'Zoek per land één hardloopgroep met een trainer die er zin in heeft. Neem persoonlijk contact op, met een mail of bericht aan de groep zelf. Stuur deze link mee: happyelectra.africa/runners/?trainer=1. Meedoen is gratis. Vragen over later beantwoord je persoonlijk.', 'w' => 'john', 'h' => 'veld', 'p' => 0, 's' => 0],
  'leeftijd15' => ['t' => 'Hardlopers vanaf 18 jaar: laat de regels nakijken', 'u' => 'Lopers bevestigen dat ze 18 jaar of ouder zijn. Een trainer bevestigt dat voor de lopers die hij toevoegt. Laat de regels in Nederland, Ghana, Kenia en Guinee nakijken.', 'w' => 'john', 'h' => 'site', 'p' => 0, 's' => 0],
  'pakket330' => ['t' => 'Pakket voor docenten nauwkeurig samenstellen', 'u' => 'Schrijf per onderdeel op: naam, aantal, gewicht, maat, nieuw of tweedehands, en of het ook daar te koop is. Alles werkt op 4 tot 5 volt. Schrijf erbij waar de stroom vandaan komt: losse lithiumcellen mogen niet met de post.', 'w' => 'john', 'h' => 'bouw', 'p' => 0, 's' => 0],
  'kast330' => ['t' => 'Voorraadkast voor ondernemers', 'u' => 'Voor later. Materiaal dat thuis ligt, delen met ondernemers die een eigen proef willen doen. De analyse staat in de Google Sheet, tabblad 05.30, deel 14.', 'w' => 'john', 'h' => 'veld', 'p' => 0, 'f' => 1, 's' => 0],
  'regelaar330' => ['t' => 'Vermogensregelaar: ontwerp delen met Claude', 'u' => 'Stuur het schema of duidelijke foto\'s, met alle onderdelen en hun waarden. Claude maakt er een tekening van. Elektriciens leren daarmee welke kabel waar hoort. Laat een bevoegde elektricien de tekening nakijken voordat iemand ermee werkt: er staat 230 volt op.', 'w' => 'john', 'h' => 'bouw', 'p' => 0, 's' => 0],
  'tafel330' => ['t' => 'Tafeltje van de rijstkoker: foto\'s maken', 'u' => 'Maak foto\'s van voren, van opzij, van onderen en van elke verbinding. Leg er een meetlint bij. Claude tekent het tafeltje na en zet het bij 3D bouwen: stap voor stap in elkaar zetten.', 'w' => 'john', 'h' => 'bouw', 'p' => 0, 's' => 0],
  'gebruik330' => ['t' => '3D bouwen: laten zien hoe je de Alles-Koker gebruikt', 'u' => 'Een knop bij 3D bouwen die stap voor stap laat zien hoe je ermee kookt. Kan beginnen als de foto\'s van het tafeltje er zijn.', 'w' => 'claude', 'h' => 'bouw', 'p' => 0, 's' => 0],
  'chatbots330' => ['t' => 'Chatbots Ama en Kofi: aanpak maken', 'u' => 'Lees de kennisbank en maak een plan voor de twee chatbots. Deel nooit het hele Google-bestand: laat wachtwoorden, de besloten kring en antwoorden van bezoekers eruit. Test eerst met 30 echte vragen in de werkmap, daarna pas op de website.', 'w' => 'claude', 'h' => 'site', 'p' => 0, 's' => 0],
  'tevreden330' => ['t' => 'Website: ben je zelf heel tevreden?', 'u' => 'Loop de site rustig langs: startscherm, film, geld verdienen, rondkijken, spelen, workshops, Leefstijl en 3D. Schrijf per onderdeel op wat nog beter moet. Pas als deze taak klaar is, gaan we onbekende mensen benaderen.', 'w' => 'john', 'h' => 'site', 'p' => 1, 's' => 0],
  'pen330' => ['t' => 'Practical Education Network in Ghana om raad vragen', 'u' => 'Zij leren docenten in Ghana doe-lessen geven met goedkoop materiaal. Misschien een partner voor het pakket voor docenten. Vraag eerst alleen om raad.', 'w' => 'john', 'h' => 'veld', 'p' => 0, 'f' => 1, 's' => 0],
  'nakijk331' => ['t' => 'Teksten nakijken: proef met 10 teksten', 'u' => 'Op het scherm Vandaag staat de knop Teksten nakijken. Je ziet één tekst tegelijk. Tik Goed of Anders, namelijk. Zeg daarna of deze manier prettig werkt.', 'w' => 'john', 'h' => 'site', 'p' => 1, 's' => 0],
  'maan40' => ['t' => '€10 per nieuwe maan voor één hardloopgroep: per land aanzetten', 'u' => 'Het is gebouwd en staat overal uit. Aanzetten doe je bij Binnen, onder €10 per nieuwe maan. Vraag eerst in dat land na of het mag. In Ghana kan dat bij de National Lottery Authority. In Kenia bestaat een aparte vergunning voor niet-commerciële acties. Vraag het ook na in Nederland en Guinee. Claude is geen jurist.', 'w' => 'john', 'h' => 'site', 'p' => 0, 's' => 0],
  'tab-actiekaarten' => ['t' => 'Tabblad Actiekaarten Workshops: een nummer geven of opruimen', 'u' => 'In Google Sheet 3 (3). Bevat een link naar een Google-presentatie en teksten voor workshop-actiekaarten om hardware-testers te werven (Knutselen, Koken & Kletsen!). Advies: nummer geven bij de andere workshops, hoofdstuk 05. Geen haast.', 'w' => 'john', 'h' => 'anders', 'p' => 0, 's' => 0],
  'tab-bots' => ['t' => 'Tabblad Bots: een nummer geven of opruimen', 'u' => 'In Google Sheet 3 (3). Beschrijft het architectuurvoorstel voor de 6 bots (zoals Ama en Kofi) in eigen code via Telegram en WhatsApp, met doelgroepen en veiligheidsregels. Advies: eerst laten nakijken wat al gebouwd is, daarna nummer geven. Geen haast.', 'w' => 'john', 'h' => 'anders', 'p' => 0, 's' => 0],
  'tab-startmodel' => ['t' => 'Tabblad Start Model Alles Koker: een nummer geven of opruimen', 'u' => 'In Google Sheet 3 (3). Productomschrijving van het Start Model: een elektrisch bedieningspaneel waarmee een standaard rijstkoker als alleskoker werkt op zwakke netwerken. Ook welke rijstkokers passen. Advies: vergelijken met tabblad 02.03 en daarna bij hoofdstuk 02 zetten. Geen haast.', 'w' => 'john', 'h' => 'anders', 'p' => 0, 's' => 0],
  'tab-kennisfeb' => ['t' => 'Tabblad Knowledge Base AI feb. 2026: bewaren of archiveren', 'u' => 'In Google Sheet 3 (3). Bevat alleen een Google Drive-link naar de AI-kennisbank van februari 2026. Advies: archiveren. De Kennisbank, tabblad 00.06, is nu leidend. Geen haast.', 'w' => 'john', 'h' => 'anders', 'p' => 0, 's' => 0],
  'tab-aantekeningen' => ['t' => 'Tabblad Aantekeningen John vanaf 2020: een nummer geven of opruimen', 'u' => 'In Google Sheet 3 (3). Bevat een link naar een presentatie en een inhoudsopgave met oude aantekeningen en testplannen, over kookapparatuur, elektriciteit en testen in Guinee. Advies: bewaren en een nummer geven. Jouw testervaring staat nergens anders zo bij elkaar. Geen haast.', 'w' => 'john', 'h' => 'anders', 'p' => 0, 's' => 0],
  'tab-briefkaarten' => ['t' => 'Tabblad Briefkaarten spel Electra: een nummer geven of opruimen', 'u' => 'In Google Sheet 3 (3). Bevat een link naar een presentatie en de tekst en het adres voor de briefkaarten van het spel Electra. Advies: er staat een adres in. Haal dat eruit of bewaar het bij de besloten kring. Geen haast.', 'w' => 'john', 'h' => 'anders', 'p' => 0, 's' => 0],
  'tab-techniekdag' => ['t' => 'Tabblad Workshops ai, techniekdag 2026: een nummer geven of opruimen', 'u' => 'In Google Sheet 3 (3). Bevat een link naar een presentatie en een lijst met benodigdheden, spelonderdelen en maten van de plattegrond voor de workshops. Advies: nummer geven bij de andere workshops, hoofdstuk 05. Geen haast.', 'w' => 'john', 'h' => 'anders', 'p' => 0, 's' => 0]];
if (!isset($db['vast']) || !is_array($db['vast'])) $db['vast'] = [];
foreach ($db['taken'] as $i => $x) if (strpos($x['t'], '€40 per nieuwe maan voor één hardloopgroep') === 0) { $db['taken'][$i]['t'] = $VAST['maan40']['t']; $db['taken'][$i]['u'] = $VAST['maan40']['u']; hb_bewaar(); } // 0.322: het werd €10
foreach ($VAST as $k => $x) if (!in_array($k, $db['vast'], true)) { if (count($db['taken']) < 1000) $db['taken'][] = ['c' => $k] + hb_taak($x); $db['vast'][] = $k; hb_bewaar(); }
/* 0.330 (besluit John 23-12): eerst de website af, daarna pas onbekende mensen benaderen. Eén keer: open taken over benaderen gaan naar Later (f = 1). John kan elke taak zelf terugzetten. */
if (empty($db['fase330'])) {
  foreach ($db['taken'] as $i => $x) { if ($x['s'] === 2 || !empty($x['f'])) continue;
    if (preg_match('/\b(benader\w*|aanschrijven|uitnodig\w*|werven|gesprek(ken)?|interviews?|bellen|bel|loopgroep\w*|hardloopgroep\w*|atletiekclub\w*|kerk(en)?|moskee\w*|partners? zoeken|flyers?|promot\w*|verspreid\w*|vrienden)\b/iu', $x['t'])) $db['taken'][$i]['f'] = 1; }
  $db['fase330'] = 1; hb_bewaar();
}
/* 0.443 (John 31-12): drie niveaus. p = 2 hoog, 1 middel, 0 laag. Eén keer omzetten; daarna telt wat John zelf kiest (z = 1). */
if (empty($db['p3'])) { foreach ($db['taken'] as $i => $x) $db['taken'][$i]['p'] = !empty($x['f']) ? 0 : (!empty($x['p']) ? 2 : (empty($x['c']) && empty($x['r']) && $x['m'] > 1798666800 ? 1 : 0)); $db['p3'] = 1; hb_bewaar(); }
require_once __DIR__ . '/werklijst.php';
/* 0.437 (John 30-12): taken op volgorde van belang. De lijst staat in werklijst.php. Elke nieuwe datum wordt één keer verwerkt. Wat John zelf afvinkte, blijft klaar. Niets wordt gewist. */
$prio = he_prio();
if ((isset($db['prio']) ? $db['prio'] : '') !== $prio['op']) {
  foreach ($db['taken'] as $i => $x) $db['taken'][$i]['r'] = 0;
  $zoek = function ($c, $t) use (&$db) { foreach ($db['taken'] as $i => $x) if ((isset($x['c']) && $x['c'] === $c) || $x['t'] === $t) return $i; return -1; };
  foreach ($prio['lijst'] as $nr => $x) { $i = $zoek($x[0], $x[3]); $eigen = '';
    if (isset($x[5])) foreach ($db['taken'] as $j => $q) if ($j !== $i && $q['s'] !== 2 && empty($q['c']) && preg_match($x[5], $q['t'])) { // John maakte hem zelf al: één taak, met zijn tekst erbij
      $eigen = 'Jouw taak: ' . $q['t'] . ($q['u'] !== '' ? '. ' . $q['u'] : '') . "\n\n";
      if ($i >= 0 && $db['taken'][$i]['s'] !== 2) { array_splice($db['taken'], $i, 1); if ($j > $i) $j--; }
      $i = $j; break; }
    $x[4] = $eigen . $x[4]; $oud = $i >= 0 ? $db['taken'][$i] : null;
    if ($eigen === '' && $oud && strpos($oud['u'], 'Jouw taak: ') === 0 && ($e = strpos($oud['u'], "\n\n")) !== false) $x[4] = substr($oud['u'], 0, $e + 2) . $x[4]; // eigen tekst van John blijft staan
    if ($oud && $oud['s'] === 2) continue;
    if (!$oud && in_array($x[0], isset($db['prioweg']) ? $db['prioweg'] : [], true)) continue; // John wiste hem
    $q = hb_taak(['t' => $x[3], 'u' => $x[4], 'w' => $x[1], 'h' => $x[2], 'p' => $oud && !empty($oud['z']) ? $oud['p'] : ($nr < $prio['hoog'] ? 2 : ($nr < $prio['middel'] ? 1 : 0)), 's' => $oud ? $oud['s'] : 0, 'f' => 0], $oud); $q['r'] = $nr + 1; $q['c'] = $x[0];
    if ($oud) $db['taken'][$i] = $q; elseif (count($db['taken']) < 1000) $db['taken'][] = $q; }
  foreach ($prio['klaar'] as $x) { $i = $zoek($x[0], $x[3]);
    if ($i < 0) { if (count($db['taken']) >= 1000) continue; $q = hb_taak(['t' => $x[3], 'u' => $x[4], 'w' => $x[1], 'h' => $x[2], 's' => 2]); $q['c'] = $x[0]; $db['taken'][] = $q; }
    elseif ($db['taken'][$i]['s'] !== 2) { $db['taken'][$i]['s'] = 2; $db['taken'][$i]['k'] = time(); } }
  foreach ($db['taken'] as $i => $x) if ($x['s'] !== 2 && preg_match($prio['af'], $x['t'])) { $db['taken'][$i]['s'] = 2; $db['taken'][$i]['k'] = time(); }
  $db['prioweg'] = array_map(function ($x) { return $x[0]; }, array_merge($prio['lijst'], $prio['klaar'])); $db['prio'] = $prio['op']; hb_bewaar();
}
$nu = time(); $uit = ['ok' => true, 'nu' => $nu, 'taken' => $db['taken']]; $uit['werk'] = he_werklijst(); $uit['wl'] = $db['wl'] ?: new stdClass;
// bezoek
$te = json_decode((string)@file_get_contents(hb_map('he_teller') . '/he_teller.json'), true); $dg = is_array($te) && isset($te['d']) && is_array($te['d']) ? $te['d'] : []; $bz = []; $top = [];
for ($i = 13; $i >= 0; $i--) { $d = date('Y-m-d', strtotime("-$i day", strtotime('today 12:00'))); $s = 0; foreach (isset($dg[$d]) ? $dg[$d] : [] as $k => $n) { if (strncmp($k, 'b:', 2) === 0) $s += (int)$n; if ($i < 7 && strncmp($k, 's:', 2) === 0) $top[substr($k, 2)] = (isset($top[substr($k, 2)]) ? $top[substr($k, 2)] : 0) + (int)$n; } $bz[] = [$d, $s]; }
arsort($top); $uit['bezoek'] = $bz; $uit['nk'] = $db['nk'] ?: new stdClass; $uit['kring'] = $db['kring'];
$du = []; for ($i = 27; $i >= 0; $i--) foreach (isset($dg[$d = date('Y-m-d', strtotime("-$i day", strtotime('today 12:00')))]) ? $dg[$d] : [] as $k => $n) if (preg_match('#^d:h(\d+)/(ja|nee)/([a-z]{2})$#D', $k, $m)) { if (!isset($du[$m[1]])) $du[$m[1]] = ['ja' => 0, 'nee' => 0, 'l' => []]; $du[$m[1]][$m[2]] += (int)$n; if ($m[2] === 'nee') $du[$m[1]]['l'][$m[3]] = (isset($du[$m[1]]['l'][$m[3]]) ? $du[$m[1]]['l'][$m[3]] : 0) + (int)$n; } $uit['duid'] = $du ?: new stdClass; $uit['top'] = array_slice($top, 0, 8, true) ?: new stdClass;
// taakstappen laatste 30 dagen (alleen dagtotalen per taak en per stad, geen personen/cookies/kijktijd)
$trLeeg = function () { return ['open' => 0, 'aanmeld' => 0, 'start' => 0, 'af' => 0, 'verstuurd' => 0]; };
$trTot = $trLeeg(); $trTaak = []; $trStad = [];
for ($i = 29; $i >= 0; $i--) {
  $dd = date('Y-m-d', strtotime("-$i day", strtotime('today 12:00')));
  foreach (isset($dg[$dd]) && is_array($dg[$dd]) ? $dg[$dd] : [] as $k => $n) {
    if (!preg_match('#^f:(open|aanmeld|start|af|verstuurd)/([A-Za-z0-9-]{2,12})/([a-z]{4,10})$#D', (string)$k, $m)) continue;
    $v = (int)$n;
    $trTot[$m[1]] += $v;
    if (!isset($trTaak[$m[2]])) $trTaak[$m[2]] = $trLeeg();
    $trTaak[$m[2]][$m[1]] += $v;
    if (!isset($trStad[$m[3]])) $trStad[$m[3]] = $trLeeg();
    $trStad[$m[3]][$m[1]] += $v;
  }
}
$uit['trechter'] = ['totaal' => $trTot, 'taak' => $trTaak ?: new stdClass, 'stad' => $trStad ?: new stdClass];
// antwoorden
$a = array_reverse(array_values(hb_antw())); $w7 = 0; $niet = 0; $lijst = []; $gz = array_flip($db['gezien']);
foreach ($a as $x) { if ($x['t'] > $nu - 7 * 86400) { $w7++; if (!$x['sheet']) $niet++; }
  if (count($lijst) < 60) { $it = $x['it']; $f = function ($k) use ($it) { return isset($it[$k]) && is_scalar($it[$k]) ? substr((string)preg_replace('/[^\P{C}]/u', '', (string)$it[$k]), 0, 60) : ''; };
    $lijst[] = ['i' => $x['i'], 't' => $x['t'], 'sheet' => $x['sheet'], 'blok' => $f('blok'), 'rol' => $f('rol'), 'stad' => $f('stad'), 'taal' => $f('taal'), 'n' => isset($it['antwoorden']) && is_array($it['antwoorden']) ? count($it['antwoorden']) : 0, 'gezien' => isset($gz[$x['i']])]; } }
require_once __DIR__ . '/marktreis.php';
$uit['marktreizen'] = marktReizen($a);
$uit['antw'] = ['week' => $w7, 'niet' => $niet, 'lijst' => $lijst];
// hardlopers
$h = json_decode((string)@file_get_contents($hf), true); $ma = (int)floor(gmmktime(0, 0, 0, (int)date('n'), (int)date('j'), (int)date('Y')) / 86400); $ma -= ($ma + 3) % 7; $n = 0; $km = 0; $ml = []; $hw = []; $hn = 0; $ho = [];
if (is_array($h) && isset($h['p'])) {
  foreach ($h['p'] as $u) { $s = 0; foreach ($u['r'] as $r) if ($r['d'] >= $ma && $r['d'] <= $ma + 6) $s += $r['k']; if ($s) { $n++; $km += $s; } if (!empty($u['hw']) && is_array($u['hw'])) { $hn++; foreach ($u['hw'] as $x) $hw[$x] = (isset($hw[$x]) ? $hw[$x] : 0) + 1; if (!empty($u['ho'])) $ho[] = $u['ho']; } }
  foreach (array_reverse(isset($h['m']) ? $h['m'] : []) as $m) { if (count($ml) >= 60) break; $u = isset($h['p'][$m['k']]) ? $h['p'][$m['k']] : null; $r = [];
    if ($u) foreach ($u['r'] as $q) if ($q['d'] >= $m['w'] && $q['d'] <= $m['w'] + 6) $r[] = [gmdate('Y-m-d', $q['d'] * 86400), $q['k'], $q['m']];
    $ml[] = ['i' => $m['i'], 't' => $m['t'], 'r' => $m['r'], 'auto' => $m['door'] === 'auto', 's' => $m['s'], 'wat' => isset($m['wat']) ? $m['wat'] : '', 'n' => $u ? $u['n'] : '', 'c' => $u ? $u['c'] : '', 'ci' => $u ? $u['ci'] : '', 'runs' => $r]; }
}
$uit['lopers'] = ['n' => $n, 'km' => round($km, 1), 'allen' => is_array($h) && isset($h['p']) ? count($h['p']) : 0]; $uit['meld'] = $ml; arsort($hw); $uit['horloge'] = ['n' => $hn, 'per' => $hw ?: new stdClass, 'anders' => array_slice(array_values(array_unique($ho)), 0, 30)]; $uit['tg'] = hb_tg();
// trainersgroepen: hoeveel van de laatste 4 weken is er iets ingevuld
$tg4 = []; if (is_array($h) && isset($h['t'])) { $per = []; foreach ($h['p'] as $u) if (isset($u['gt'], $h['t'][$u['gt']])) { $q = &$per[$u['gt']]; if (!$q) $q = ['l' => 0, 'z' => 0, 'w' => [], 'km' => 0, 'tr' => 0, 'zelf' => 0]; $q['l']++; if (!empty($u['los'])) $q['z']++; foreach ($u['r'] as $r) { $wi = intdiv($ma + 6 - $r['d'], 7); if ($wi >= 0 && $wi < 4) { $q['w'][$wi] = 1; $q[empty($r['tr']) ? 'zelf' : 'tr']++; } if ($r['d'] >= $ma && $r['d'] <= $ma + 6) $q['km'] += $r['k']; } unset($q); }
  foreach ($h['t'] as $id => $t) { $q = isset($per[$id]) ? $per[$id] : ['l' => 0, 'z' => 0, 'w' => [], 'km' => 0, 'tr' => 0, 'zelf' => 0]; $tg4[] = ['id' => (string)$id, 'n' => $t['n'], 'c' => $t['c'], 'ci' => $t['ci'], 'open' => $t['open'], 'm' => $t['m'] * 86400, 's' => $t['s'] * 86400, 'l' => $q['l'], 'z' => $q['z'], 'w' => count($q['w']), 'km' => round($q['km'], 1), 'tr' => $q['tr'], 'zelf' => $q['zelf']]; }
  usort($tg4, function ($a, $b) { return $b['s'] <=> $a['s'] ?: $b['l'] <=> $a['l']; }); }
$uit['trainers'] = array_slice($tg4, 0, 200);
$uit['ak'] = hb_ak();
// feedback uit de apps, nieuwste eerst
$fb = json_decode((string)@file_get_contents(hb_map('he_feedback') . '/he_feedback.json'), true); $uit['feedback'] = is_array($fb) && isset($fb['f']) && is_array($fb['f']) ? array_slice(array_reverse(array_values(array_filter($fb['f'], function($x){ return $x['t'] > time()-365*86400; }))), 0, 200) : [];
require_once __DIR__ . '/maan.php'; $hm = is_array($h) && isset($h['p']) ? $h : ['p' => [], 't' => []]; if (!isset($hm['t'])) $hm['t'] = []; hm_ronde($hm, hm_vandaag()); $uit['maan'] = hm_beheer($hm, hm_vandaag());
// cijfers voor verbeteringen (wash/stem.php)
require_once __DIR__ . '/stem.php'; $sm = hs_lees(); $uit['stem'] = $sm === null ? null : hs_stand($sm);
require_once __DIR__ . '/verhaal.php'; $hv = hv_lees(); $uit['verhaal'] = $hv === null ? null : hv_beheer($hv);
require_once __DIR__ . '/posts.php'; $hp = hp_lees(); $uit['posts'] = $hp === null ? null : hp_beheer($hp);
require_once __DIR__ . '/ak_proef.php'; $uit['akp'] = akp_status();
require_once __DIR__ . '/film_stem.php'; $uit['film_stem'] = film_stem_status();
$uit['zuri'] = hb_zuri();
$uit['esy'] = hb_esy();
// misbruik in 24 uur
$dag = $nu - 86400; $fw = 0; foreach ($db['fout'] as $x) if ($x[0] > $dag) $fw++;
$mb = 0; foreach (hb_staart(hb_map('he_runners') . '/he_misbruik.txt', 200000) as $l) if ((int)$l > $dag) $mb++;
$vol = 0; foreach ((array)glob(sys_get_temp_dir() . '/he_wash_rl/*.txt') as $f) if (@filemtime($f) > $dag && substr_count((string)@file_get_contents($f), "\n") >= 29) $vol++;
$uit['mis'] = ['wachtwoord' => $fw, 'hardlopers' => $mb, 'antwoorden' => $vol, 'in' => array_slice(array_reverse($db['in']), 0, 5)];
// server
$c = hb_cfg(); $vrij = @disk_free_space($dir); $heel = @disk_total_space($dir); $kl = $c['kopie'] !== '' && is_file($c['kopie']) ? @filemtime($c['kopie']) : 0;
$eind = ['8.1' => '2025-12-31', '8.2' => '2026-12-31', '8.3' => '2027-12-31', '8.4' => '2028-12-31', '8.5' => '2029-12-31']; $pv = PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION;
$rt = dirname(__DIR__);
$uit['server'] = ['vast' => $c['vast'], 'config' => $c['gevonden'], 'php' => $pv, 'phpTot' => isset($eind[$pv]) ? $eind[$pv] : '', 'vrij' => $vrij && $heel ? (int)round($vrij / 1073741824) : null, 'vol' => $vrij && $heel ? $vrij / $heel < 0.1 : false, 'kopie' => $kl,
  'fouten' => (bool)(ini_get('display_errors') && strtolower((string)ini_get('display_errors')) !== 'off' && ini_get('display_errors') !== '0'), 'toonversie' => (bool)ini_get('expose_php'), 'cfgdicht' => !(strpos((string)realpath($dir), (string)realpath($rt)) === 0)];
hb_uit($uit);
