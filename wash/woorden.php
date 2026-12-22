<?php
/* Solar Beat: spelers verbeteren samen de raadsels (besluit John 22-12-2026).
 * Een verbetering geldt pas in het spel als twee verschillende spelers het eens zijn.
 * - Geen namen: elke telefoon heeft een willekeurige sleutel; hier staat alleen een hash.
 * - Van het internetadres bewaren we hooguit 1 dag een versleutelde afdruk, zodat één persoon niet twee keer telt.
 * - Alleen de tekst van het raadsel kan zo veranderen. Een ander woord gaat alleen naar John.
 * - Opslag buiten de webmap, net als het scorebord. Geen geheimen in dit bestand.
 * Terugdraaien: zet de sleutel van het raadsel in $WEG.
 */
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
$WEG = [];
$TALEN = ['es', 'fr', 'sw', 'tw', 'su'];
$BLOCK = ['fuck', 'shit', 'kut', 'hoer', 'nigger', 'nigga', 'kanker', 'putain', 'merde', 'connard', 'pute', 'puta', 'mierda', 'malaya', 'kuma', 'sex', 'porn', 'kwasea', 'gyimi', 'bitch'];
function hw_uit($a, $c = 200) { http_response_code($c); echo json_encode($a, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE); exit; }
function hw_dir() {
  $cfg = '/etc/happyelectra/wash-config.php'; $BACKUP_FILE = '';
  if (is_readable($cfg)) { require $cfg; if (!empty($BACKUP_FILE)) { $d = dirname($BACKUP_FILE); if (is_dir($d) && is_writable($d)) return $d; } }
  $d = sys_get_temp_dir() . '/he_scores'; if (!is_dir($d)) @mkdir($d, 0700, true); return $d;
}
function hw_ip() {
  $ip = isset($_SERVER['REMOTE_ADDR']) ? (string)$_SERVER['REMOTE_ADDR'] : '';
  if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) && !empty($_SERVER['HTTP_X_FORWARDED_FOR'])) { $x = array_map('trim', explode(',', (string)$_SERVER['HTTP_X_FORWARDED_FOR'])); $l = end($x); if (filter_var($l, FILTER_VALIDATE_IP)) $ip = $l; }
  return $ip;
}
function hw_tekst($t, $BLOCK) { // '' = niet bruikbaar
  $t = trim((string)preg_replace('/\s+/u', ' ', (string)preg_replace('/[\x00-\x1F\x7F<>"`\\\\{}\[\]]/u', '', (string)$t)));
  if ($t === '' || strlen($t) > 480 || preg_match_all('/./us', $t) > 160 || preg_match_all('/./us', $t) < 3) return '';
  if (preg_match('/https?:|www\.|\.(com|net|org|africa|gh|ke|gn|ng|sn)\b|@|\d[\d\s.\-]{5,}/iu', $t)) return '';
  $low = function_exists('mb_strtolower') ? mb_strtolower($t, 'UTF-8') : strtolower($t);
  foreach ($BLOCK as $w) if (preg_match('/(^|[^\p{L}])' . preg_quote($w, '/') . '([^\p{L}]|$)/u', $low)) return '';
  return $t;
}
function hw_norm($t) { $t = function_exists('mb_strtolower') ? mb_strtolower($t, 'UTF-8') : strtolower($t); return trim((string)preg_replace('/[\s.!?,;:…«»\'’-]+/u', ' ', $t)); }

if ($_SERVER['REQUEST_METHOD'] !== 'POST') hw_uit(['ok' => false], 405);
$raw = file_get_contents('php://input'); if ($raw === false || strlen($raw) > 3000) hw_uit(['ok' => false], 413);
$in = json_decode($raw, true); if (!is_array($in)) hw_uit(['ok' => false], 400);
$sec = isset($in['sec']) && is_string($in['sec']) ? $in['sec'] : ''; if (!preg_match('/^[A-Za-z0-9]{16,40}$/', $sec)) hw_uit(['ok' => false], 400);
$taal = isset($in['taal']) && is_string($in['taal']) ? $in['taal'] : ''; if (!in_array($taal, $TALEN, true)) hw_uit(['ok' => false], 400);
$wie = substr(hash('sha256', 'he-woord|' . $sec), 0, 20);

$fp = @fopen(hw_dir() . '/he_woorden.json', 'c+'); if (!$fp) hw_uit(['ok' => false, 'fout' => 'opslag'], 503);
flock($fp, LOCK_EX); $db = json_decode(stream_get_contents($fp) ?: '{}', true); if (!is_array($db)) $db = [];
if (empty($db['zout'])) $db['zout'] = bin2hex(random_bytes(16)); foreach (['w', 'rem'] as $k) if (!isset($db[$k]) || !is_array($db[$k])) $db[$k] = [];
$nu = time(); $ip = substr(hash_hmac('sha256', hw_ip(), $db['zout']), 0, 20); $vuil = false; $fout = '';

if (isset($in['act']) && $in['act'] === 'stem') {
  $k = isset($in['k']) && is_string($in['k']) ? $in['k'] : ''; $t = hw_tekst(isset($in['t']) && is_string($in['t']) ? $in['t'] : '', $BLOCK);
  foreach ($db['rem'] as $a => $x) { $db['rem'][$a] = array_values(array_filter($x, function ($q) use ($nu) { return $nu - $q < 3600; })); if (!$db['rem'][$a]) unset($db['rem'][$a]); }
  foreach ($db['w'] as $a => $l) foreach ($l as $b => $v) foreach ($v['s'] as $c => $s) if ($s['a'] !== '' && $nu - $s['d'] > 86400) $db['w'][$a][$b]['s'][$c]['a'] = '';
  $n = isset($db['rem'][$ip]) ? count($db['rem'][$ip]) : 0;
  if (!preg_match('/^' . $taal . '\|[\p{L}]{2,24}\|[0-9a-z]{1,8}$/u', $k)) $fout = 'sleutel'; elseif ($t === '') $fout = 'tekst'; elseif ($n >= 60) $fout = 'wacht'; elseif (!isset($db['w'][$k]) && count($db['w']) >= 1000) $fout = 'vol';
  else {
    $db['rem'][$ip][] = $nu; $l = isset($db['w'][$k]) ? $db['w'][$k] : [];
    foreach ($l as $b => $v) $l[$b]['s'] = array_values(array_filter($v['s'], function ($s) use ($wie) { return $s['u'] !== $wie; })); // één stem per speler per raadsel
    $l = array_values(array_filter($l, function ($v) { return count($v['s']) > 0; }));
    $w = -1; foreach ($l as $b => $v) if (hw_norm($v['t']) === hw_norm($t)) $w = $b;
    if ($w < 0 && count($l) < 12) { $l[] = ['t' => $t, 's' => []]; $w = count($l) - 1; }
    if ($w >= 0) $l[$w]['s'][] = ['u' => $wie, 'a' => $ip, 'd' => $nu];
    $db['w'][$k] = $l;
  }
  $vuil = true;
}
$goed = []; $open = [];
foreach ($db['w'] as $k => $l) {
  if (strpos($k, $taal . '|') !== 0 || in_array($k, $WEG, true)) continue; $best = null; $bn = 0; $kan = null;
  foreach ($l as $v) { $adr = []; $n = 0; $ik = false; foreach ($v['s'] as $s) { if ($s['u'] === $wie) $ik = true; if ($s['a'] !== '' && isset($adr[$s['a']])) continue; if ($s['a'] !== '') $adr[$s['a']] = 1; $n++; }
    if ($n >= 2 && $n > $bn) { $best = $v['t']; $bn = $n; } if ($n < 2 && !$ik && $kan === null) $kan = $v['t']; }
  if ($best !== null) $goed[$k] = $best; elseif ($kan !== null) $open[$k] = $kan;
}
if ($vuil) { $j = json_encode($db, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE); if ($j !== false) { ftruncate($fp, 0); rewind($fp); fwrite($fp, $j); fflush($fp); } }
flock($fp, LOCK_UN); fclose($fp);
hw_uit(['ok' => $fout === '', 'fout' => $fout, 'goed' => (object)$goed, 'open' => (object)$open], $fout === '' ? 200 : 422);
