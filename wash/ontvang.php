<?php
/* Ontvangstpunt voor antwoorden van happyelectra.africa -> Google Sheet "Antwoorden"
 * Configuratie staat buiten de webmap in /etc/happyelectra/wash-config.php
 * (zie wash/INSTELLEN.md). Zet NOOIT echte sleutels in git.
 */
header('Content-Type: application/json; charset=utf-8');

// 0.136: controle zonder geheimen. Open in de browser: /wash/ontvang.php?controle=1
// Laat alleen zien of PHP draait en of de onderdelen klaarstaan; toont nooit een adres of sleutel.
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['controle'])) {
  $cfg = '/etc/happyelectra/wash-config.php';
  $heeftCfg = is_readable($cfg);
  $urlIngevuld = false; $sleutelIngevuld = false; $backupOk = false;
  if ($heeftCfg) {
    require $cfg;
    $urlIngevuld = !empty($GOOGLE_SCRIPT_URL) && strpos((string)$GOOGLE_SCRIPT_URL, 'VUL_HIER') === false;
    $sleutelIngevuld = !empty($SCRIPT_SLEUTEL) && strpos((string)$SCRIPT_SLEUTEL, 'VUL_HIER') === false;
    $backupOk = !empty($BACKUP_FILE) && is_dir(dirname($BACKUP_FILE)) && is_writable(dirname($BACKUP_FILE));
  }
  echo json_encode([
    'php_draait' => true,
    'curl' => function_exists('curl_init'),
    'mbstring' => function_exists('mb_substr'),
    'configuratie_gevonden' => $heeftCfg,
    'google_adres_ingevuld' => $urlIngevuld,
    'sleutel_ingevuld' => $sleutelIngevuld,
    'reservekopie_schrijfbaar' => $backupOk,
    'fotos_mogelijk' => $backupOk && function_exists('getimagesizefromstring'),
    'beeldbibliotheek_gd' => function_exists('imagecreatefromstring') && function_exists('imagejpeg'), // mag false zijn: dan werkt he_jpeg_kaal()
  ]);
  exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  http_response_code(405);
  echo json_encode(['ok' => false, 'fout' => 'Alleen POST toegestaan']);
  exit;
}

// 0.122: alleen de configuratie buiten de webmap (geen terugval naar de webmap)
$cfgPath = '/etc/happyelectra/wash-config.php';
if (!is_readable($cfgPath)) {
  http_response_code(503);
  echo json_encode(['ok' => false, 'fout' => 'Configuratie ontbreekt op server']);
  exit;
}
require $cfgPath; // definieert $GOOGLE_SCRIPT_URL, $WASH_SLEUTEL (optioneel), $BACKUP_FILE (optioneel)

// 0.122: maximaal 30 berichten per 10 minuten per IP-adres
$ip = isset($_SERVER['REMOTE_ADDR']) ? (string)$_SERVER['REMOTE_ADDR'] : 'onbekend';
// 0.138: de site draait achter traefik (docker); dan is REMOTE_ADDR altijd traefik.
// Neem dan het laatste adres uit X-Forwarded-For (dat zet traefik zelf; niet te vervalsen).
if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) && !empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
  $xff = array_map('trim', explode(',', (string)$_SERVER['HTTP_X_FORWARDED_FOR']));
  $laatste = end($xff);
  if (filter_var($laatste, FILTER_VALIDATE_IP)) { $ip = $laatste; }
}
$rlDir = sys_get_temp_dir() . '/he_wash_rl';
if (!is_dir($rlDir)) { @mkdir($rlDir, 0700, true); }
$rlFile = $rlDir . '/' . hash('sha256', $ip) . '.txt';
$nu = time(); $venster = 600; $max = 30; $stamps = [];
if (is_readable($rlFile)) {
  foreach (explode("\n", (string)@file_get_contents($rlFile)) as $t) {
    if ($t !== '' && ($nu - (int)$t) < $venster) { $stamps[] = (int)$t; }
  }
}
if (count($stamps) >= $max) {
  http_response_code(429);
  echo json_encode(['ok' => false, 'fout' => 'Te veel berichten, probeer het later opnieuw']);
  exit;
}
$stamps[] = $nu;
@file_put_contents($rlFile, implode("\n", $stamps), LOCK_EX);

$raw = file_get_contents('php://input');
if (!$raw || strlen($raw) > 1500000) {
  http_response_code(400);
  echo json_encode(['ok' => false, 'fout' => 'Ongeldig of te groot bericht']);
  exit;
}

$data = json_decode($raw, true);
if (!is_array($data) || !isset($data['items']) || !is_array($data['items'])) {
  http_response_code(400);
  echo json_encode(['ok' => false, 'fout' => 'Geen items gevonden']);
  exit;
}

if (!empty($WASH_SLEUTEL)) {
  $inKey = isset($data['sleutel']) ? (string)$data['sleutel'] : '';
  if (!hash_equals((string)$WASH_SLEUTEL, $inKey)) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'fout' => 'Ongeldige sleutel']);
    exit;
  }
}

// 0.300: foto's (data:image/...) werden op 2000 tekens afgekapt. Nu bewaren we ze buiten de webmap
// en gaat alleen een korte link naar de Sheet. De naam komt uit de inhoud: niet te raden, en nooit dubbel.
$NIEUWE_FOTOS = []; $FOTO_TIJD = [];
function he_fotos_terug() { // lukt de Sheet niet, dan stuurt de telefoon alles opnieuw: geen losse foto's laten staan
  global $NIEUWE_FOTOS, $FOTO_TIJD; foreach ($NIEUWE_FOTOS as $p) { clearstatcache(true, $p); $t = @filemtime($p); if ($t !== false && isset($FOTO_TIJD[$p]) && $t === $FOTO_TIJD[$p]) { @unlink($p); } }
}
// 0.303: JPEG zonder GD opschonen. Alleen de blokken die nodig zijn om het beeld te tonen blijven over;
// EXIF, GPS, opmerkingen en alles na het einde van het beeld gaan weg. Geeft null als het geen gewone JPEG is.
function he_jpeg_kaal($b) {
  $n = strlen($b);
  if ($n < 4 || substr($b, 0, 2) !== "\xFF\xD8") { return null; }
  $uit = "\xFF\xD8"; $i = 2; $beeld = false;
  while ($i < $n) {
    if ($b[$i] !== "\xFF") { return null; }
    while ($i < $n && $b[$i] === "\xFF") { $i++; }
    if ($i >= $n) { return null; }
    $m = ord($b[$i]); $i++;
    if ($m === 0xD9) { return $beeld ? $uit . "\xFF\xD9" : null; }
    if ($m === 0x00 || $m === 0x01 || ($m >= 0xD0 && $m <= 0xD8)) { return null; }
    if ($i + 2 > $n) { return null; }
    $l = (ord($b[$i]) << 8) | ord($b[$i + 1]);
    if ($l < 2 || $i + $l > $n) { return null; }
    $blok = substr($b, $i, $l); $i += $l;
    if (($m >= 0xC0 && $m <= 0xCF) || $m === 0xDB || $m === 0xDD || $m === 0xDA) { $uit .= "\xFF" . chr($m) . $blok; }
    elseif (!($m >= 0xE0 && $m <= 0xEF) && $m !== 0xFE) { return null; }
    if ($m === 0xDA) { // beeldgegevens: tot het volgende echte merkteken
      $beeld = true; $s = $i;
      while (true) {
        $p = strpos($b, "\xFF", $i);
        if ($p === false || $p + 1 >= $n) { return null; }
        $q = ord($b[$p + 1]);
        if ($q === 0x00 || ($q >= 0xD0 && $q <= 0xD7)) { $i = $p + 2; continue; }
        if ($q === 0xFF) { $i = $p + 1; continue; }
        $uit .= substr($b, $s, $p - $s); $i = $p; break;
      }
    }
  }
  return null;
}
function he_foto($v) {
  global $BACKUP_FILE, $NIEUWE_FOTOS, $FOTO_TIJD;
  if (!preg_match('#^data:image/(jpeg|png|webp);base64,#', $v, $m)) { return '(foto niet leesbaar)'; }
  $bytes = base64_decode(substr($v, strlen($m[0])), true);
  if ($bytes === false || strlen($bytes) < 100 || strlen($bytes) > 450000) { return '(foto niet leesbaar)'; }
  $info = @getimagesizefromstring($bytes);
  $ext = ['image/jpeg' => 1, 'image/png' => 1, 'image/webp' => 1];
  if (!$info || !isset($ext[$info['mime']]) || $info[0] > 2000 || $info[1] > 2000) { return '(foto niet leesbaar)'; }
  if (empty($BACKUP_FILE)) { return '(foto niet bewaard: map ontbreekt)'; }
  $dir = dirname($BACKUP_FILE) . '/fotos';
  if (!is_dir($dir)) { @mkdir($dir, 0750, true); }
  if (!is_dir($dir) || !is_writable($dir)) { return '(foto niet bewaard: map niet schrijfbaar)'; }
  $vrij = @disk_free_space($dir);
  if ($vrij !== false && $vrij < 1073741824) { return '(foto niet bewaard: schijf bijna vol)'; }
  // 0.301: foto's ouder dan 90 dagen worden opgeruimd; de map mag samen hooguit 500 MB zijn
  $som = 0;
  foreach ((array)glob($dir . '/*.{jpg,png,webp}', GLOB_BRACE) as $b) {
    $mt = @filemtime($b); if ($mt !== false && $mt < time() - 90 * 86400) { @unlink($b); } else { $som += (int)@filesize($b); }
  }
  if ($som > 500 * 1048576) { return '(foto niet bewaard: fotomap vol)'; }
  // 0.301: de foto wordt opnieuw getekend; plaatsgegevens (GPS) en verborgen inhoud verdwijnen zo
  // 0.303: mist de server de beeldbibliotheek (GD), dan halen we de verborgen gegevens zelf uit de JPEG
  $gd = function_exists('imagecreatefromstring') && function_exists('imagejpeg');
  $kaal = $gd ? null : he_jpeg_kaal($bytes);
  if (!$gd && $kaal === null) { return '(foto niet leesbaar)'; }
  $naam = substr(hash('sha256', $bytes), 0, 40) . '.jpg';
  $pad = $dir . '/' . $naam;
  if (!is_file($pad)) {
    if ($gd) {
      $im = @imagecreatefromstring($bytes);
      if (!$im) { return '(foto niet leesbaar)'; }
      ob_start(); $okJ = imagejpeg($im, null, 80); $schoon = ob_get_clean();
    } else { $okJ = true; $schoon = $kaal; }
    if (!$okJ || !$schoon || @file_put_contents($pad, $schoon, LOCK_EX) !== strlen($schoon)) { @unlink($pad); return '(foto niet bewaard)'; }
    $NIEUWE_FOTOS[] = $pad; clearstatcache(true, $pad); $FOTO_TIJD[$pad] = @filemtime($pad);
  } else { @touch($pad, time() + 1); } // in gebruik door een ander bericht: nieuwe tijd, dan ruimt niemand hem op
  return 'https://happyelectra.africa/wash/foto.php?f=' . $naam;
}
// 0.122: elk veld maximaal 2000 tekens; formules (= + - @) worden gewone tekst
function he_sub($s, $n) { if (function_exists('mb_substr')) return mb_substr($s, 0, $n); return preg_match('/^.{0,' . $n . '}/us', $s, $m) ? $m[0] : substr($s, 0, $n); } // 0.315: werkt ook zonder mbstring
function he_schoon($v, $diepte = 0) {
  if ($diepte > 5) { return null; }
  if (is_array($v)) {
    $uit = [];
    foreach (array_slice($v, 0, 200, true) as $k => $w) { $uit[he_sub((string)$k, 100)] = he_schoon($w, $diepte + 1); }
    return $uit;
  }
  if (is_string($v)) {
    if (strncmp($v, 'data:image/', 11) === 0) { return he_foto($v); }
    $v = he_sub($v, 2000);
    if ($v !== '' && strpos("=+-@\t\r", $v[0]) !== false) { $v = "'" . $v; }
  }
  return $v;
}
// 0.165: lokveld tegen automatische spam (mensen zien dit veld niet; is het gevuld, dan doen we alsof het gelukt is)
if (!empty($data['website'])) {
  echo json_encode(['ok' => true, 'opgeslagen' => 0]);
  exit;
}
// 0.165: maximaal 10 antwoorden per keer (de pagina's sturen er nooit meer)
if (count($data['items']) > 10) {
  http_response_code(413);
  echo json_encode(['ok' => false, 'fout' => 'Te veel antwoorden tegelijk (maximaal 10)']);
  exit;
}
$items = he_schoon(array_slice($data['items'], 0, 10));
$bron = he_sub(isset($data['bron']) ? (string)$data['bron'] : 'web', 40);
$ontvangen = gmdate('c');
ignore_user_abort(true); // valt het internet weg, dan maken we dit bericht toch af

// 1. Reservekopie op de server. 0.303: pas na het antwoord van de Sheet, met de uitkomst erbij.
// Lukte het niet, dan staan de antwoorden hier wel, maar zonder fotolink (de telefoon stuurt de foto opnieuw).
function he_reserve($gelukt) {
  global $BACKUP_FILE, $ontvangen, $bron, $items;
  if (empty($BACKUP_FILE)) { return; }
  $dir = dirname($BACKUP_FILE);
  if (!is_dir($dir) || !is_writable($dir)) { return; }
  $kopie = $items;
  if (!$gelukt) { array_walk_recursive($kopie, function (&$w) { if (is_string($w) && strpos($w, 'https://happyelectra.africa/wash/foto.php?f=') === 0) { $w = '(foto volgt: telefoon stuurt opnieuw)'; } }); }
  $line = json_encode(['ontvangen' => $ontvangen, 'bron' => $bron, 'naar_sheet' => $gelukt, 'items' => $kopie], JSON_UNESCAPED_UNICODE) . "\n";
  @file_put_contents($BACKUP_FILE, $line, FILE_APPEND | LOCK_EX);
}

// 2. Doorsturen naar Google Apps Script (Sheet "Antwoorden")
if (empty($GOOGLE_SCRIPT_URL)) {
  he_fotos_terug(); he_reserve(false);
  http_response_code(503);
  echo json_encode(['ok' => false, 'fout' => 'Google Script adres ontbreekt']);
  exit;
}

$payload = json_encode([
  'sleutel' => !empty($SCRIPT_SLEUTEL) ? (string)$SCRIPT_SLEUTEL : '',
  'ontvangen' => $ontvangen,
  'bron' => $bron,
  'items' => $items,
], JSON_UNESCAPED_UNICODE);

$ch = curl_init($GOOGLE_SCRIPT_URL);
curl_setopt_array($ch, [
  CURLOPT_POST => true,
  CURLOPT_POSTFIELDS => $payload,
  CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
  CURLOPT_RETURNTRANSFER => true,
  CURLOPT_FOLLOWLOCATION => true,
  CURLOPT_TIMEOUT => 15,
]);
$resp = curl_exec($ch);
$code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($resp === false || $code < 200 || $code >= 300) {
  he_fotos_terug(); he_reserve(false);
  http_response_code(502);
  echo json_encode(['ok' => false, 'fout' => 'Doorsturen naar Sheet mislukt']);
  exit;
}

$j = json_decode($resp, true);
if (!is_array($j) || empty($j['ok'])) {
  he_fotos_terug(); he_reserve(false);
  http_response_code(502);
  echo json_encode(['ok' => false, 'fout' => 'Sheet gaf geen akkoord']);
  exit;
}

he_reserve(true);
echo json_encode(['ok' => true, 'opgeslagen' => count($items)]);
