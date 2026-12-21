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
    'fotos_mogelijk' => $backupOk && function_exists('imagecreatefromstring') && function_exists('imagejpeg'),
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
$NIEUWE_FOTOS = [];
function he_fotos_terug() { // lukt de Sheet niet, dan stuurt de telefoon alles opnieuw: geen losse foto's laten staan
  global $NIEUWE_FOTOS; foreach ($NIEUWE_FOTOS as $p) { @unlink($p); }
}
function he_foto($v) {
  global $BACKUP_FILE, $NIEUWE_FOTOS;
  if (!preg_match('#^data:image/(jpeg|png|webp);base64,#', $v, $m)) { return '(foto niet leesbaar)'; }
  $bytes = base64_decode(substr($v, strlen($m[0])), true);
  if ($bytes === false || strlen($bytes) < 100 || strlen($bytes) > 450000) { return '(foto niet leesbaar)'; }
  $info = @getimagesizefromstring($bytes);
  $ext = ['image/jpeg' => 1, 'image/png' => 1, 'image/webp' => 1];
  if (!$info || !isset($ext[$info['mime']]) || $info[0] > 4000 || $info[1] > 4000) { return '(foto niet leesbaar)'; }
  if (empty($BACKUP_FILE)) { return '(foto niet bewaard: map ontbreekt)'; }
  $dir = dirname($BACKUP_FILE) . '/fotos';
  if (!is_dir($dir)) { @mkdir($dir, 0750, true); }
  if (!is_dir($dir) || !is_writable($dir)) { return '(foto niet bewaard: map niet schrijfbaar)'; }
  $vrij = @disk_free_space($dir);
  if ($vrij !== false && $vrij < 1073741824) { return '(foto niet bewaard: schijf bijna vol)'; }
  // 0.301: foto's ouder dan 90 dagen worden opgeruimd; de map mag samen hooguit 500 MB zijn
  $som = 0;
  foreach ((array)glob($dir . '/*.{jpg,png,webp}', GLOB_BRACE) as $b) {
    if (@filemtime($b) < time() - 90 * 86400) { @unlink($b); } else { $som += (int)@filesize($b); }
  }
  if ($som > 500 * 1048576) { return '(foto niet bewaard: fotomap vol)'; }
  // 0.301: de foto wordt opnieuw getekend; plaatsgegevens (GPS) en verborgen inhoud verdwijnen zo
  $naam = substr(hash('sha256', $bytes), 0, 40) . '.jpg';
  $pad = $dir . '/' . $naam;
  if (!is_file($pad)) {
    if (!function_exists('imagecreatefromstring')) { return '(foto niet bewaard: beeldbibliotheek ontbreekt)'; }
    $im = @imagecreatefromstring($bytes);
    if (!$im) { return '(foto niet leesbaar)'; }
    ob_start(); $okJ = imagejpeg($im, null, 80); $schoon = ob_get_clean();
    if (!$okJ || !$schoon || @file_put_contents($pad, $schoon, LOCK_EX) !== strlen($schoon)) { @unlink($pad); return '(foto niet bewaard)'; }
    $NIEUWE_FOTOS[] = $pad;
  }
  return 'https://happyelectra.africa/wash/foto.php?f=' . $naam;
}
// 0.122: elk veld maximaal 2000 tekens; formules (= + - @) worden gewone tekst
function he_schoon($v, $diepte = 0) {
  if ($diepte > 5) { return null; }
  if (is_array($v)) {
    $uit = [];
    foreach (array_slice($v, 0, 200, true) as $k => $w) { $uit[mb_substr((string)$k, 0, 100)] = he_schoon($w, $diepte + 1); }
    return $uit;
  }
  if (is_string($v)) {
    if (strncmp($v, 'data:image/', 11) === 0) { return he_foto($v); }
    $v = mb_substr($v, 0, 2000);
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
$bron = mb_substr(isset($data['bron']) ? (string)$data['bron'] : 'web', 0, 40);
$ontvangen = gmdate('c');

// 1. Reservekopie op de server (als map/bestand schrijfbaar is)
if (!empty($BACKUP_FILE)) {
  $dir = dirname($BACKUP_FILE);
  if (is_dir($dir) && is_writable($dir)) {
    $line = json_encode([
      'ontvangen' => $ontvangen,
      'bron' => $bron,
      'items' => $items,
    ], JSON_UNESCAPED_UNICODE) . "\n";
    @file_put_contents($BACKUP_FILE, $line, FILE_APPEND | LOCK_EX);
  }
}

// 2. Doorsturen naar Google Apps Script (Sheet "Antwoorden")
if (empty($GOOGLE_SCRIPT_URL)) {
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
  he_fotos_terug();
  http_response_code(502);
  echo json_encode(['ok' => false, 'fout' => 'Doorsturen naar Sheet mislukt']);
  exit;
}

$j = json_decode($resp, true);
if (!is_array($j) || empty($j['ok'])) {
  he_fotos_terug();
  http_response_code(502);
  echo json_encode(['ok' => false, 'fout' => 'Sheet gaf geen akkoord']);
  exit;
}

echo json_encode(['ok' => true, 'opgeslagen' => count($items)]);
