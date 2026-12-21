<?php
/* 0.300: toont een foto van een Data Collector. De foto's staan buiten de webmap (naast de reservekopie).
 * Alleen wie de lange naam kent (die staat in de Sheet) kan een foto openen; er is geen lijst. */
header('X-Content-Type-Options: nosniff');
header('X-Robots-Tag: noindex, nofollow');
header('Referrer-Policy: no-referrer');
$f = isset($_GET['f']) && is_string($_GET['f']) ? $_GET['f'] : '';
$cfg = '/etc/happyelectra/wash-config.php';
if (!preg_match('/^[0-9a-f]{40}\.(jpg|png|webp)$/D', $f, $m) || !is_readable($cfg)) { http_response_code(404); exit; }
require $cfg;
$pad = empty($BACKUP_FILE) ? '' : dirname($BACKUP_FILE) . '/fotos/' . $f;
if ($pad === '' || !is_file($pad)) { http_response_code(404); exit; }
header('Content-Type: ' . ['jpg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'][$m[1]]);
header('Content-Length: ' . filesize($pad));
header('Cache-Control: private, max-age=86400');
readfile($pad);
