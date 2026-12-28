<?php
/* Seintjes op de telefoon van John, via zijn eigen Telegram-bot. Hoort bij wash/beheer.php.
 * - De sleutel van de bot vult John zelf in op zijn dashboard. Hij staat buiten de webmap, nooit in deze code.
 * - Een seintje bevat nooit namen, antwoorden of andere gegevens van bezoekers. Alleen: er is iets, kijk op je dashboard.
 * - Hetzelfde soort seintje komt hooguit één keer per 6 uur.
 * - Lukt het sturen niet, dan merkt een bezoeker daar niets van.
 */
if (isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) { http_response_code(404); exit; }

function he_al_vast() { // vaste map buiten de website, of '' (dan elk zijn eigen tijdelijke map)
  $cfg = '/etc/happyelectra/wash-config.php'; $BACKUP_FILE = '';
  if (is_readable($cfg)) require $cfg;
  $d = !empty($BACKUP_FILE) ? dirname($BACKUP_FILE) : '';
  return $d !== '' && is_dir($d) && is_writable($d) ? [$d, $BACKUP_FILE] : ['', ''];
}
function he_al_map($naam) { $v = he_al_vast(); return $v[0] !== '' ? $v[0] : sys_get_temp_dir() . '/' . $naam; }

function he_tg($sleutel, $wat, $p) { // vraag aan Telegram; geeft ['ok' => ..] of null
  if (!preg_match('/^\d{5,12}:[A-Za-z0-9_-]{30,60}$/D', $sleutel)) return null;
  $basis = (string)getenv('HE_TG_TEST'); if (strpos($basis, 'http://127.0.0.1:') !== 0) $basis = 'https://api.telegram.org'; // alleen voor de test op onze eigen computer
  $url = $basis . '/bot' . $sleutel . '/' . $wat; $js = json_encode($p, JSON_UNESCAPED_UNICODE);
  if (function_exists('curl_init')) {
    $c = curl_init($url); curl_setopt_array($c, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => $js, CURLOPT_HTTPHEADER => ['Content-Type: application/json'], CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 4, CURLOPT_TIMEOUT => 8, CURLOPT_FOLLOWLOCATION => false]);
    $r = curl_exec($c); if ($r === false) return null;
  } else {
    $r = @file_get_contents($url, false, stream_context_create(['http' => ['method' => 'POST', 'header' => "Content-Type: application/json\r\n", 'content' => $js, 'timeout' => 8, 'ignore_errors' => true, 'follow_location' => 0]]));
    if ($r === false) return null;
  }
  $j = json_decode((string)$r, true); return is_array($j) ? $j : null;
}
function he_al_stand($doe) { // kleine stand met slot: wanneer ging welk seintje weg
  $f = @fopen(he_al_map('he_beheer') . '/he_alarm.json', 'c+'); if (!$f) return false;
  flock($f, LOCK_EX); $s = json_decode((string)stream_get_contents($f), true); if (!is_array($s)) $s = [];
  $r = $doe($s); ftruncate($f, 0); rewind($f); fwrite($f, json_encode($s)); fflush($f); flock($f, LOCK_UN); fclose($f); return $r;
}
function he_al_bot() {
  $db = json_decode((string)@file_get_contents(he_al_map('he_beheer') . '/he_beheer.json'), true);
  return is_array($db) && !empty($db['tg']['t']) && !empty($db['tg']['c']) ? $db['tg'] : null;
}
function he_alarm($soort, $tekst, $wacht = 21600) {
  $b = he_al_bot(); if (!$b) return false;
  if (!he_al_stand(function (&$s) use ($soort, $wacht) { if (isset($s['op'][$soort]) && time() - $s['op'][$soort] < $wacht) return false; $s['op'][$soort] = time(); return true; })) return false;
  $r = he_tg($b['t'], 'sendMessage', ['chat_id' => $b['c'], 'text' => $tekst . "\n\nKijk op je dashboard:\nhttps://happyelectra.africa/beheer/", 'link_preview_options' => ['is_disabled' => true]]);
  $ok = is_array($r) && !empty($r['ok']);
  he_al_stand(function (&$s) use ($ok, $soort) { if ($ok) $s['goed'] = time(); else { $s['mis'] = time(); unset($s['op'][$soort]); $s['op']['wacht'] = time(); } return true; });
  return $ok;
}
/* Rondje langs de rest, hooguit één keer per uur. Loopt mee als iemand de site opent. */
require_once __DIR__ . '/ak_kosten.php';
function he_alarm_ronde() {
  if (!he_al_bot()) return;
  if (!he_al_stand(function (&$s) { if (isset($s['ronde']) && time() - $s['ronde'] < 3600) return false; $s['ronde'] = time(); return true; })) return;
  ak_kosten_alarm(ak_kosten()); // Ook na betaalde proeven, buiten de proef zelf.
  $d = he_al_map('he_beheer'); $vrij = @disk_free_space($d); $heel = @disk_total_space($d);
  if ($vrij && $heel && $vrij / $heel < 0.1) he_alarm('schijf', 'De schijf van de server is bijna vol.', 86400);
  $te = json_decode((string)@file_get_contents(he_al_map('he_teller') . '/he_teller.json'), true); $n = [];
  for ($i = 0; $i < 14; $i++) { $k = date('Y-m-d', strtotime("-$i day")); $n[$i] = 0; foreach (isset($te['d'][$k]) && is_array($te['d'][$k]) ? $te['d'][$k] : [] as $g => $x) if (strncmp((string)$g, 'b:', 2) === 0) $n[$i] += (int)$x; }
  if ($n[0] > 200 && $n[0] > 5 * array_sum(array_slice($n, 1)) / 13) he_alarm('bezoek', 'Er is vandaag opvallend veel bezoek op de site: ' . $n[0] . ' keer geopend.', 86400);
  $kop = he_al_vast()[1]; $g = $kop !== '' ? @filesize($kop) : 0; $f = $g ? @fopen($kop, 'rb') : false;
  if ($f) { // antwoorden die niet in de Google Sheet kwamen
    if ($g > 400000) { fseek($f, $g - 400000); fgets($f); } $mis = [];
    while (($l = fgets($f)) !== false) { $r = json_decode($l, true); if (!is_array($r) || !isset($r['items']) || !is_array($r['items'])) continue; if (strtotime((string)(isset($r['ontvangen']) ? $r['ontvangen'] : '')) < time() - 86400) continue;
      foreach ($r['items'] as $it) { if (!is_array($it)) continue; $id = (isset($it['id']) && is_scalar($it['id']) ? $it['id'] : md5((string)json_encode($it))) . '|' . (isset($it['start']) && is_scalar($it['start']) ? $it['start'] : ''); if (isset($r['naar_sheet']) && !$r['naar_sheet']) $mis[$id] = 1; else unset($mis[$id]); } }
    fclose($f); if ($mis) he_alarm('sheet', (count($mis) === 1 ? 'Er kwam 1 antwoord' : 'Er kwamen ' . count($mis) . ' antwoorden') . ' niet in de Google Sheet. Ze staan wel veilig op de server.', 86400);
  }
}
