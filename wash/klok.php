<?php
/* Vaste klok voor de server (opdracht 68, John 29-12-2026).
 * - Werkt ALLEEN vanaf de opdrachtregel (cron), nooit via het internet.
 * - Een tweede klok kan niet tegelijk lopen (exclusief slot zonder wachten).
 * - Draait he_alarm_ronde(), ruimt verlopen uitnodigingen en oude gegevens op, en stuurt Zuri-herinneringen.
 */
if (PHP_SAPI !== 'cli') {
  http_response_code(404);
  exit;
}

require_once __DIR__ . '/zuri.php';

function klok_draai($nu = null) {
  $lockPad = bot_map() . '/he_klok.lock';
  $lock = @fopen($lockPad, 'c');
  if (!$lock || !flock($lock, LOCK_EX | LOCK_NB)) {
    if ($lock) fclose($lock);
    return ['ok' => false, 'reden' => 'bezet'];
  }
  try {
    he_alarm_ronde();
    $opgeruimd = bot_mensen_opruimen($nu);
    $herinneringen = zuri_herinneringen($nu);
    return ['ok' => true, 'opgeruimd' => $opgeruimd, 'herinneringen' => $herinneringen];
  } finally {
    flock($lock, LOCK_UN);
    fclose($lock);
  }
}

if (isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) {
  $nu = null;
  if (isset($argv[1]) && ctype_digit((string)$argv[1])) $nu = (int)$argv[1];
  $res = klok_draai($nu);
  echo json_encode($res, JSON_UNESCAPED_UNICODE) . "\n";
  exit($res['ok'] ? 0 : 2);
}
