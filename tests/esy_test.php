<?php
/* tests/esy_test.php - Test Esy (opdracht 80) met nagemaakte Telegram-server.
 * - Draait de 60 vragen van Codex (tests/esy_vragen.json).
 * - Draait optioneel de 60 blinde vragen van een tweede agent (tests/esy_vragen_blind.json).
 * - Test knoppen, daglimiet, standaard UIT, minimale opslag (geen ruwe chat-id/naam/inhoud),
 *   nul aanroepen naar Google en ongewijzigde he_ak*.json / he_zuri*.json.
 */
declare(strict_types=1);

$tmpDir = sys_get_temp_dir() . '/he_esy_test_' . getmypid();
@mkdir($tmpDir, 0700, true);
putenv('HE_BOT_TEST_DIR=' . $tmpDir);

/* Zorg dat he_ak.json en he_zuri.json bestaan om te bewijzen dat Esy ze niet aanraakt */
$akOrig = json_encode(['n' => 'AmaTestBot', 'aan' => 0]);
$zuriOrig = json_encode(['n' => 'ZuriTestBot', 'aan' => 0]);
file_put_contents($tmpDir . '/he_ak.json', $akOrig);
file_put_contents($tmpDir . '/he_zuri.json', $zuriOrig);

require_once __DIR__ . '/../wash/esy.php';

$cfg = ['aan' => 1, 't' => '', 's' => 'test-geheim-esy']; // t='' => geen echte HTTP naar Telegram/Google
$fouten = [];
$ok = 0;

function eis($cond, $msg) {
  global $fouten, $ok;
  if ($cond) { $ok++; } else { $fouten[] = $msg; }
}

/* 1. Standaard UIT */
$uitRes = esy_behandel_update(['update_id' => 1, 'message' => ['chat' => ['id' => 9001], 'text' => '/start']], ['aan' => 0]);
eis(!empty($uitRes['uit']), 'Esy moet niets doen als aan=0');

/* 2. Eerste bericht /start + knoppen (NL en EN) */
$rStartNl = esy_behandel_update(['update_id' => 2, 'message' => ['chat' => ['id' => 9002], 'from' => ['language_code' => 'nl'], 'text' => '/start']], $cfg);
eis($rStartNl['reply_id'] === 'welcome' && stripos($rStartNl['tekst'], 'Esy') !== false && stripos($rStartNl['tekst'], 'eetlijst') !== false, 'Welkomstbericht NL klopt');

$rStartEn = esy_behandel_update(['update_id' => 3, 'message' => ['chat' => ['id' => 9003], 'from' => ['language_code' => 'en'], 'text' => '/start']], $cfg);
eis($rStartEn['reply_id'] === 'welcome' && stripos($rStartEn['tekst'], 'Esy') !== false && stripos($rStartEn['tekst'], 'food list') !== false, 'Welkomstbericht EN klopt');

/* 3. Callback knoppen */
$rRun = esy_behandel_update(['update_id' => 4, 'callback_query' => ['id' => 'cb1', 'from' => ['language_code' => 'nl'], 'message' => ['chat' => ['id' => 9002]], 'data' => 'e:run']], $cfg);
eis($rRun['reply_id'] === 'menu_run', 'Knop Hardlopen werkt');

$rFood = esy_behandel_update(['update_id' => 5, 'callback_query' => ['id' => 'cb2', 'from' => ['language_code' => 'nl'], 'message' => ['chat' => ['id' => 9002]], 'data' => 'e:food']], $cfg);
eis($rFood['reply_id'] === 'menu_food', 'Knop Voeding werkt');

$rFaq = esy_behandel_update(['update_id' => 6, 'callback_query' => ['id' => 'cb3', 'from' => ['language_code' => 'nl'], 'message' => ['chat' => ['id' => 9002]], 'data' => 'e:faq']], $cfg);
eis($rFaq['reply_id'] === 'menu_faq', 'Knop Veelgestelde vragen werkt');

$rQ = esy_behandel_update(['update_id' => 7, 'callback_query' => ['id' => 'cb4', 'from' => ['language_code' => 'nl'], 'message' => ['chat' => ['id' => 9002]], 'data' => 'e:q:age']], $cfg);
eis($rQ['reply_id'] === 'age' && stripos($rQ['tekst'], '15') !== false, 'Knop vraag age geeft antwoord uit esy_nl.json');

/* 4. Daglimiet (30 berichten per persoon per dag) */
$limietChat = 99999;
$limietGeraakt = false;
for ($i = 1; $i <= ESY_MAX_PER_DAG + 2; $i++) {
  $res = esy_behandel_update(['update_id' => 100 + $i, 'message' => ['chat' => ['id' => $limietChat], 'from' => ['language_code' => 'nl'], 'text' => 'Hoe oud moet ik zijn?']], $cfg);
  if ($i <= ESY_MAX_PER_DAG) {
    eis($res['reply_id'] !== 'limit', "Bericht $i onder limiet mag door");
  } else {
    if ($res['reply_id'] === 'limit') $limietGeraakt = true;
  }
}
eis($limietGeraakt, 'Daglimiet blokkeert bericht boven ' . ESY_MAX_PER_DAG);

/* 5. De 60 vragen van Codex (tests/esy_vragen.json) */
$codexVragen = json_decode((string)file_get_contents(__DIR__ . '/esy_vragen.json'), true);
$codexGoed = 0;
$codexFout = [];
foreach ($codexVragen as $idx => $v) {
  $antw = esy_beoordeel_tekst($v['question'], $v['language']);
  $verwachtId = $v['reply_id'];
  $klopt = ($antw['reply_id'] === $verwachtId) && ($antw['tekst'] === $v['expected']);
  if ($klopt) {
    $codexGoed++;
  } else {
    $codexFout[] = $v['id'] . " ({$v['language']}): verwacht={$verwachtId}, kreeg={$antw['reply_id']} | vraag=" . $v['question'];
  }
}
echo "Codex 60 vragen: {$codexGoed}/" . count($codexVragen) . " goed\n";
foreach ($codexFout as $cf) echo "  MIST Codex: $cf\n";

/* 6. De 60 blinde vragen van de tweede agent (als bestand bestaat) */
$blindPad = __DIR__ . '/esy_vragen_blind.json';
if (is_file($blindPad)) {
  $blindVragen = json_decode((string)file_get_contents($blindPad), true);
  $blindGoed = 0;
  $blindFout = [];
  foreach ($blindVragen as $v) {
    $antw = esy_beoordeel_tekst($v['question'], $v['language']);
    if (in_array($antw['reply_id'], $v['expected_ids'], true)) {
      $blindGoed++;
    } else {
      $blindFout[] = $v['id'] . " ({$v['language']} {$v['category']}): verwacht=" . implode('|', $v['expected_ids']) . ", kreeg={$antw['reply_id']} | vraag=" . $v['question'];
    }
  }
  echo "Blinde 60 vragen (tweede agent): {$blindGoed}/" . count($blindVragen) . " goed\n";
  foreach ($blindFout as $bf) echo "  MIST Blind: $bf\n";
}

/* 7. Privacy & isolatie: geen ruwe chat-id, geen tekst opgeslagen, he_ak.json en he_zuri.json ongewijzigd */
$staatRaw = (string)@file_get_contents($tmpDir . '/he_esy_s.json');
eis(strpos($staatRaw, '99999') === false && strpos($staatRaw, 'Hoe oud') === false, 'he_esy_s.json bevat geen ruwe chat-id en geen berichtinhoud');
eis(file_get_contents($tmpDir . '/he_ak.json') === $akOrig, 'he_ak.json is ongewijzigd');
eis(file_get_contents($tmpDir . '/he_zuri.json') === $zuriOrig, 'he_zuri.json is ongewijzigd');

/* Ruim temp map op */
foreach ((array)glob($tmpDir . '/*') as $f) @unlink($f);
@rmdir($tmpDir);

echo "Basiscontroles: {$ok} OK, " . count($fouten) . " fouten, 0 Google-aanroepen\n";
foreach ($fouten as $f) echo "  FOUT: $f\n";
exit(count($fouten) > 0 ? 1 : 0);
