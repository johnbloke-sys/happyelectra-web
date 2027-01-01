<?php
/* Feedback uit de apps en advies van vakmensen. John leest dit op zijn dashboard (wash/beheer.php).
 * - Bewaard: soort, tekst, scherm, eventueel antwoord en rol, taal, versie, tijd. Geen naam, geen sleutel, geen leesbaar IP-adres.
 * - Buiten de webmap, hooguit een jaar en hooguit 1000 berichten.
 */
require_once __DIR__ . '/alarm.php';
header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: no-store'); header('X-Content-Type-Options: nosniff');
function hf_uit($a, $c = 200) { http_response_code($c); echo json_encode($a, JSON_UNESCAPED_UNICODE); exit; }
$dir = he_al_map('he_feedback'); if (!is_dir($dir)) @mkdir($dir, 0700, true); $file = $dir . '/he_feedback.json';
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['controle'])) hf_uit(['ok' => is_writable($dir), 'php' => PHP_VERSION, 'blijvend' => he_al_vast()[0] !== '', 'leesbaar' => !is_file($file) || is_array(json_decode((string)@file_get_contents($file), true))]);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') hf_uit(['ok' => false], 405);
if (isset($_SERVER['HTTP_SEC_FETCH_SITE']) && !in_array($_SERVER['HTTP_SEC_FETCH_SITE'], ['same-origin', 'none'], true)) hf_uit(['ok' => false], 403);
$raw = (string)file_get_contents('php://input', false, null, 0, 8001); if (strlen($raw) > 8000) hf_uit(['ok' => false], 413);
$in = json_decode($raw, true); if (!is_array($in)) hf_uit(['ok' => false], 400);
$k = function ($n, $re) use ($in) { return isset($in[$n]) && is_string($in[$n]) && preg_match($re, $in[$n]) ? $in[$n] : null; };
$id = $k('id', '/^[0-9a-f]{16}$/D'); $app = $k('app', '/^(hardlopen|leefstijl|experts|taak)$/D'); $soort = $k('soort', '/^(fout|vraag|idee|fijn|anders|expert)$/D');
$taak = $app === 'taak';
if ($taak) {
    // Alleen vaste waarden, ook bij rechtstreeks ingestuurde meldingen.
    $stad = $k('stad', '/^(kumasi|kitale|nairobi|conakry|dakar|lagos|kampala|kigali)$/D');
    $ticket = $k('taak', '/^(DC-T(0[bm]?|1[a-d]|2b?|[3467]|5[a-d])|LANG-T[1-8]|TEXT-T1|BUILD-T1|ENTRE-T1|NL-T1)$/D');
    $keuzes = ['fijn'=>'Alles was duidelijk', 'vraag'=>'Vraag niet begrepen', 'fout'=>'Iets werkte niet',
        'betaling'=>'Betaalmoment onduidelijk', 'tijd'=>'Duurde te lang', 'internet'=>'Internet viel weg',
        'taal'=>'Taal was moeilijk', 'anders'=>'Andere reden'];
    $antwoord = $k('antwoord', '/^[a-z]{1,10}$/D');
    if (!$stad || !$ticket || !isset($keuzes[$antwoord]) || !$k('taal', '/^(nl|en|fr|es|sw|tw|su)$/D')) hf_uit(['ok'=>false], 400);
    $soort = in_array($antwoord, ['fijn','vraag','fout'], true) ? $antwoord : 'anders';
}
if ($id === null || $app === null || $soort === null) hf_uit(['ok' => false], 400);
$expert = $app === 'experts';
if ($expert !== ($soort === 'expert')) hf_uit(['ok' => false], 400);
if ($expert) {
    if (!$k('scherm', '/^keuze-([1-9]|10)$/D') || !$k('taal', '/^(nl|en|fr|es|sw|tw|su)$/D')) hf_uit(['ok' => false], 400);
    foreach (['antwoord','rol'] as $veld) {
        if (!isset($in[$veld]) || !is_int($in[$veld]) || $in[$veld] < 0 || $in[$veld] > 4) hf_uit(['ok' => false], 400);
    }
}
$t = isset($in['tekst']) && is_string($in['tekst']) && preg_match('//u', $in['tekst']) ? $in['tekst'] : '';
$t = trim((string)preg_replace('/[^\P{C}\n]/u', '', $t)); if (preg_match('/^.{0,600}/us', $t, $m)) $t = $m[0];
if ($taak) $t = $keuzes[$antwoord];
if ($t === '' && $soort !== 'fijn') hf_uit(['ok' => false], 422);
$lock = @fopen($dir . '/he_feedback.lock', 'c'); if (!$lock || !flock($lock, LOCK_EX)) hf_uit(['ok' => false], 503);
$db = is_file($file) ? json_decode((string)@file_get_contents($file), true) : ['f' => [], 'r' => []];
if (!is_array($db) || !isset($db['f']) || !is_array($db['f'])) hf_uit(['ok' => false], 503); // kapot bestand nooit overschrijven
foreach ($db['f'] as $x) if ($x['i'] === $id) hf_uit(['ok' => true]); // al binnen
// rem: 20 vakadviezen en 6 overige per uur per adres en 300 per dag samen; van het adres staat hier alleen een onleesbare code, die na een uur bij het volgende bericht verdwijnt
$ip = isset($_SERVER['REMOTE_ADDR']) ? (string)$_SERVER['REMOTE_ADDR'] : ''; if (preg_match('/^(10\.|127\.|192\.168\.|172\.(1[6-9]|2\d|3[01])\.|::1$|f[cd])/i', $ip) && !empty($_SERVER['HTTP_X_FORWARDED_FOR'])) { $q = array_map('trim', explode(',', (string)$_SERVER['HTTP_X_FORWARDED_FOR'])); $ip = (string)end($q); }
$nu = time(); $zout = isset($db['z']) && is_string($db['z']) ? $db['z'] : bin2hex(random_bytes(16)); $db['z'] = $zout; $h = hash('sha256', $zout . $ip);
$db['r'] = array_values(array_filter(isset($db['r']) && is_array($db['r']) ? $db['r'] : [], function ($x) use ($nu) { return $x[0] > $nu - 3600; }));
$van = 0; foreach ($db['r'] as $x) if ($x[1] === $h && ($x[2] ?? false) === $expert) $van++; $dag = 0; foreach ($db['f'] as $x) if ($x['t'] > $nu - 86400) $dag++;
if ($van >= ($expert ? 20 : 6) || $dag >= 300) hf_uit(['ok' => false], 429);
$db['r'][] = [$nu, $h, $expert];
$db['f'] = array_values(array_filter($db['f'], function ($x) use ($nu) { return $x['t'] > $nu - 365 * 86400; }));
$db['f'][] = ['i' => $id, 't' => $nu, 'a' => $app, 's' => $soort, 'x' => $t, 'w' => (string)$k('scherm', '/^[a-z0-9-]{1,24}$/D'), 'l' => (string)$k('taal', '/^[a-z]{2}$/D'), 'v' => (string)$k('v', '/^[0-9.]{1,8}$/D'), 'g' => 0];
if ($taak) {
    $laatste = count($db['f']) - 1;
    $db['f'][$laatste]['stad'] = $stad;
    $db['f'][$laatste]['w'] = $ticket;
    $db['f'][$laatste]['v'] = '';
}
if ($expert) {
    $laatste = count($db['f']) - 1;
    $db['f'][$laatste]['antwoord'] = $in['antwoord'];
    $db['f'][$laatste]['rol'] = $in['rol'];
}
$db['f'] = array_slice($db['f'], -1000);
$js = json_encode($db, JSON_UNESCAPED_UNICODE); $tmp = $file . '.nieuw';
if ($js === false || @file_put_contents($tmp, $js) !== strlen($js) || !@chmod($tmp, 0600) || !@rename($tmp, $file)) { @unlink($tmp); hf_uit(['ok' => false], 503); }
flock($lock, LOCK_UN); fclose($lock);
echo json_encode(['ok' => true]); if (function_exists('fastcgi_finish_request')) fastcgi_finish_request();
if ($taak) exit;
he_alarm('feedback', $expert ? 'Er is nieuw advies van een vakmens.' : 'Er is nieuwe feedback uit de ' . ($app === 'hardlopen' ? 'hardloop-app' : 'leefstijl-app') . '.');
