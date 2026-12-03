<?php
/* Ontvangstpunt voor antwoorden van happyelectra.africa -> Google Sheet "Antwoorden"
 * Configuratie staat buiten de webmap in /etc/happyelectra/wash-config.php
 * (zie wash/INSTELLEN.md). Zet NOOIT echte sleutels in git.
 */
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  http_response_code(405);
  echo json_encode(['ok' => false, 'fout' => 'Alleen POST toegestaan']);
  exit;
}

$cfgPath = '/etc/happyelectra/wash-config.php';
if (!is_readable($cfgPath)) {
  $cfgPath = __DIR__ . '/config.php';
}
if (!is_readable($cfgPath)) {
  http_response_code(503);
  echo json_encode(['ok' => false, 'fout' => 'Configuratie ontbreekt op server']);
  exit;
}
require $cfgPath; // definieert $GOOGLE_SCRIPT_URL, $WASH_SLEUTEL (optioneel), $BACKUP_FILE (optioneel)

$raw = file_get_contents('php://input');
if (!$raw || strlen($raw) > 512000) {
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

$items = array_slice($data['items'], 0, 50);
$bron = isset($data['bron']) ? (string)$data['bron'] : 'web';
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
$err = curl_error($ch);
curl_close($ch);

if ($resp === false || $code < 200 || $code >= 300) {
  http_response_code(502);
  echo json_encode(['ok' => false, 'fout' => 'Doorsturen naar Sheet mislukt', 'code' => $code, 'err' => $err]);
  exit;
}

$j = json_decode($resp, true);
if (!is_array($j) || empty($j['ok'])) {
  http_response_code(502);
  echo json_encode(['ok' => false, 'fout' => 'Sheet gaf geen akkoord']);
  exit;
}

echo json_encode(['ok' => true, 'opgeslagen' => count($items)]);
