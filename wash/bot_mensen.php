<?php
/* Mensen, rollen en eenmalige uitnodigingen voor bots (opdracht 68, John 29-12-2026).
 * - Opgeslagen in he_bot_mensen.json buiten de website, met hetzelfde slot als he_ak.json.
 * - Alleen: chatnummer, voornaam, stad, taal, rol, datum (+ voortgang/pauze/herinnering).
 * - Rollen Zuri: kandidaat, data_collector, hub_operator. Onbekend/kapot/gepauzeerd = geen rol.
 * - Aparte rol voor Kofi (kofi_rol) voorbereid voor opdracht 72.
 * - Gegevens verdwijnen na 6 maanden zonder contact, of meteen als John of de persoon dat vraagt.
 */
if (isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) { http_response_code(404); exit; }

require_once __DIR__ . '/bot_kern.php';

const BOT_MENSEN_BESTAND = 'he_bot_mensen';
const BOT_UITNODIGING_SEC = 604800; // 7 dagen
const BOT_BEWAAR_SEC = 15811200;    // 6 maanden (183 dagen)
const BOT_ZURI_ROLLEN = ['kandidaat', 'data_collector', 'hub_operator'];
const BOT_KOFI_ROLLEN = ['junior', 'bouwer', 'senior'];

function bot_mensen_schoon_naam($s) {
  if (!is_string($s) || !preg_match('//u', $s)) return '';
  $s = trim((string)preg_replace('/[^\P{C}]/u', '', $s));
  return preg_match('/^.{0,40}/us', $s, $m) ? trim($m[0]) : '';
}

function bot_mensen_taal_ok($taal) {
  return in_array($taal, ['nl', 'en'], true) ? $taal : 'en';
}

function bot_mensen_stand() {
  $db = bot_lees(BOT_MENSEN_BESTAND);
  if ($db === null) return null;
  if (!isset($db['mensen']) || !is_array($db['mensen'])) $db['mensen'] = [];
  if (!isset($db['uitnodigingen']) || !is_array($db['uitnodigingen'])) $db['uitnodigingen'] = [];
  return $db;
}

function bot_mensen_vind($chat) {
  $chat = (string)$chat;
  if ($chat === '') return null;
  $db = bot_mensen_stand();
  if ($db === null) return null; // kapot bestand -> veilig dicht
  return isset($db['mensen'][$chat]) && is_array($db['mensen'][$chat]) ? $db['mensen'][$chat] : null;
}

function bot_mensen_zuri_rol($chat) {
  $m = bot_mensen_vind($chat);
  if ($m === null) return '';
  if (!empty($m['gepauzeerd_door']) && $m['gepauzeerd_door'] === 'john') return '';
  $rol = isset($m['rol']) && is_string($m['rol']) ? $m['rol'] : '';
  return in_array($rol, BOT_ZURI_ROLLEN, true) ? $rol : '';
}

function bot_mensen_uitnodiging_maak($naam, $stad, $taal, $rol, $nu = null) {
  $nu = $nu === null ? time() : (int)$nu;
  $naam = bot_mensen_schoon_naam($naam);
  if ($naam === '' || !bot_stad_ok($stad) || !in_array($rol, BOT_ZURI_ROLLEN, true)) return false;
  $taal = bot_mensen_taal_ok($taal);
  $code = bin2hex(random_bytes(16)); // 32 willekeurige tekens
  $item = [
    'code' => $code,
    'naam' => $naam,
    'stad' => $stad,
    'taal' => $taal,
    'rol' => $rol,
    'aangemaakt' => $nu,
    'vervalt' => $nu + BOT_UITNODIGING_SEC
  ];
  $ok = bot_bestand(BOT_MENSEN_BESTAND, function (&$db) use ($code, $item, $nu) {
    if (!isset($db['mensen']) || !is_array($db['mensen'])) $db['mensen'] = [];
    if (!isset($db['uitnodigingen']) || !is_array($db['uitnodigingen'])) $db['uitnodigingen'] = [];
    foreach ($db['uitnodigingen'] as $k => $u) {
      if (!is_array($u) || (int)($u['vervalt'] ?? 0) < $nu) unset($db['uitnodigingen'][$k]);
    }
    if (count($db['uitnodigingen']) >= 200) return false;
    $db['uitnodigingen'][$code] = $item;
    return true;
  });
  return $ok ? $item : null;
}

function bot_mensen_uitnodiging_trek_in($code) {
  if (!is_string($code) || !preg_match('/^[a-f0-9]{16,64}$/D', $code)) return false;
  return bot_bestand(BOT_MENSEN_BESTAND, function (&$db) use ($code) {
    if (empty($db['uitnodigingen'][$code])) return false;
    unset($db['uitnodigingen'][$code]);
    return true;
  });
}

/* Gebruikt een eenmalige code. Geeft ['ok'=>true,'mens'=>...] of ['ok'=>false,'reden'=>'ongeldig'|'verlopen'|'opslag'] */
function bot_mensen_uitnodiging_gebruik($code, $chat, $nu = null) {
  $nu = $nu === null ? time() : (int)$nu;
  $chat = (string)$chat;
  if ($chat === '' || !is_string($code) || !preg_match('/^[a-f0-9]{16,64}$/D', $code)) {
    return ['ok' => false, 'reden' => 'ongeldig'];
  }
  $res = bot_bestand(BOT_MENSEN_BESTAND, function (&$db) use ($code, $chat, $nu) {
    if (!isset($db['mensen']) || !is_array($db['mensen'])) $db['mensen'] = [];
    if (!isset($db['uitnodigingen']) || !is_array($db['uitnodigingen'])) $db['uitnodigingen'] = [];
    if (!isset($db['uitnodigingen'][$code]) || !is_array($db['uitnodigingen'][$code])) {
      return ['ok' => false, 'reden' => 'ongeldig'];
    }
    $u = $db['uitnodigingen'][$code];
    unset($db['uitnodigingen'][$code]); // werkt precies een keer
    if ((int)($u['vervalt'] ?? 0) < $nu) {
      return ['ok' => false, 'reden' => 'verlopen'];
    }
    $oud = isset($db['mensen'][$chat]) && is_array($db['mensen'][$chat]) ? $db['mensen'][$chat] : [];
    $mens = [
      'chat' => $chat,
      'naam' => (string)$u['naam'],
      'stad' => (string)$u['stad'],
      'taal' => bot_mensen_taal_ok((string)$u['taal']),
      'rol' => (string)$u['rol'],
      'kofi_rol' => isset($oud['kofi_rol']) && in_array($oud['kofi_rol'], BOT_KOFI_ROLLEN, true) ? $oud['kofi_rol'] : 'junior',
      'datum' => $nu,
      'contact' => $nu,
      'pauze' => false,
      'gepauzeerd_door' => '',
      'taak' => isset($oud['taak']) ? (string)$oud['taak'] : '',
      'stappen' => isset($oud['stappen']) && is_array($oud['stappen']) ? $oud['stappen'] : [],
      'herinnering' => ['laatst' => 0, 'aantal' => 0, 'sein' => false]
    ];
    $db['mensen'][$chat] = $mens;
    return ['ok' => true, 'mens' => $mens];
  });
  return is_array($res) ? $res : ['ok' => false, 'reden' => 'opslag'];
}

function bot_mensen_zet_rol($chat, $rol) {
  $chat = (string)$chat;
  if ($rol !== '' && !in_array($rol, BOT_ZURI_ROLLEN, true)) return false;
  return bot_bestand(BOT_MENSEN_BESTAND, function (&$db) use ($chat, $rol) {
    if (empty($db['mensen'][$chat]) || !is_array($db['mensen'][$chat])) return false;
    $db['mensen'][$chat]['rol'] = $rol;
    return true;
  });
}

function bot_mensen_zet_pauze($chat, $pauze, $door = 'zelf') {
  $chat = (string)$chat;
  $pauze = (bool)$pauze;
  $door = in_array($door, ['john', 'zelf'], true) ? $door : 'zelf';
  return bot_bestand(BOT_MENSEN_BESTAND, function (&$db) use ($chat, $pauze, $door) {
    if (empty($db['mensen'][$chat]) || !is_array($db['mensen'][$chat])) return false;
    $db['mensen'][$chat]['pauze'] = $pauze;
    $db['mensen'][$chat]['gepauzeerd_door'] = $pauze ? $door : '';
    return true;
  });
}

function bot_mensen_zet_taak($chat, $taak) {
  $chat = (string)$chat;
  $taak = is_string($taak) ? trim($taak) : '';
  return bot_bestand(BOT_MENSEN_BESTAND, function (&$db) use ($chat, $taak) {
    if (empty($db['mensen'][$chat]) || !is_array($db['mensen'][$chat])) return false;
    $stad = (string)($db['mensen'][$chat]['stad'] ?? '');
    if ($taak !== '' && !in_array($taak, bot_open_taken($stad), true)) return false;
    if (($db['mensen'][$chat]['taak'] ?? '') !== $taak) {
      $db['mensen'][$chat]['taak'] = $taak;
      $db['mensen'][$chat]['stappen'] = [];
      $db['mensen'][$chat]['herinnering'] = ['laatst' => 0, 'aantal' => 0, 'sein' => false];
      $db['mensen'][$chat]['taak_melding'] = $taak;
    }
    return true;
  });
}

function bot_mensen_vink_stap($chat, $taak, $stap, $maxStappen, $nu = null) {
  $nu = $nu === null ? time() : (int)$nu;
  $chat = (string)$chat;
  $stap = (int)$stap;
  if ($stap < 0 || $stap >= (int)$maxStappen) return null;
  return bot_bestand(BOT_MENSEN_BESTAND, function (&$db) use ($chat, $taak, $stap, $nu) {
    if (empty($db['mensen'][$chat]) || !is_array($db['mensen'][$chat])) return null;
    $m = &$db['mensen'][$chat];
    if (($m['taak'] ?? '') !== $taak) return null;
    $st = isset($m['stappen']) && is_array($m['stappen']) ? array_values(array_unique(array_map('intval', $m['stappen']))) : [];
    $idx = array_search($stap, $st, true);
    if ($idx === false) $st[] = $stap;
    else array_splice($st, $idx, 1);
    sort($st);
    $m['stappen'] = $st;
    $m['contact'] = $nu;
    $m['herinnering'] = ['laatst' => 0, 'aantal' => 0, 'sein' => false];
    return $m;
  });
}

function bot_mensen_contact($chat, $nu = null) {
  $nu = $nu === null ? time() : (int)$nu;
  $chat = (string)$chat;
  return bot_bestand(BOT_MENSEN_BESTAND, function (&$db) use ($chat, $nu) {
    if (empty($db['mensen'][$chat]) || !is_array($db['mensen'][$chat])) return false;
    $db['mensen'][$chat]['contact'] = $nu;
    $db['mensen'][$chat]['herinnering'] = ['laatst' => 0, 'aantal' => 0, 'sein' => false];
    return true;
  });
}

function bot_mensen_wis($chat) {
  $chat = (string)$chat;
  return bot_bestand(BOT_MENSEN_BESTAND, function (&$db) use ($chat) {
    if (empty($db['mensen'][$chat])) return false;
    unset($db['mensen'][$chat]);
    return true;
  });
}

function bot_mensen_opruimen($nu = null) {
  $nu = $nu === null ? time() : (int)$nu;
  return bot_bestand(BOT_MENSEN_BESTAND, function (&$db) use ($nu) {
    $weg = ['mensen' => 0, 'uitnodigingen' => 0];
    if (!isset($db['mensen']) || !is_array($db['mensen'])) $db['mensen'] = [];
    if (!isset($db['uitnodigingen']) || !is_array($db['uitnodigingen'])) $db['uitnodigingen'] = [];
    foreach ($db['uitnodigingen'] as $k => $u) {
      if (!is_array($u) || (int)($u['vervalt'] ?? 0) < $nu) {
        unset($db['uitnodigingen'][$k]);
        $weg['uitnodigingen']++;
      }
    }
    foreach ($db['mensen'] as $k => $m) {
      $laatst = (int)($m['contact'] ?? ($m['datum'] ?? 0));
      if ($laatst > 0 && ($nu - $laatst) > BOT_BEWAAR_SEC) {
        unset($db['mensen'][$k]);
        $weg['mensen']++;
      }
    }
    return $weg;
  });
}
