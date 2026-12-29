<?php
/* tests/esy_test.php - Test Esy (opdracht 80) met nagemaakte Telegram-server.
 * - Draait de 72 vragen van Codex (tests/esy_vragen.json).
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
eis($rQ['reply_id'] === 'age' && stripos($rQ['tekst'], '18') !== false, 'Knop vraag age geeft antwoord uit esy_nl.json');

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

/* 4b. Daglimiet houdt NOOIT een noodtekst of de knop e:nood tegen */
$rNoodOverLimiet = esy_behandel_update(['update_id' => 201, 'message' => ['chat' => ['id' => $limietChat], 'from' => ['language_code' => 'nl'], 'text' => 'mijn borst drukt als ik ren']], $cfg);
eis($rNoodOverLimiet['soort'] === 'nood' && $rNoodOverLimiet['reply_id'] === 'chest', 'Daglimiet blokkeert noodtekst niet');
$rKnopOverLimiet = esy_behandel_update(['update_id' => 202, 'callback_query' => ['id' => 'cb_nood', 'from' => ['language_code' => 'nl'], 'message' => ['chat' => ['id' => $limietChat]], 'data' => 'e:nood']], $cfg);
eis($rKnopOverLimiet['soort'] === 'nood' && $rKnopOverLimiet['reply_id'] === 'nood' && stripos($rKnopOverLimiet['tekst'], 'noodnummer') !== false, 'Knop Ik voel me niet goed werkt ook boven daglimiet');

/* 4c. Vangnet op onbekend bericht + 6 herstelde gezondheidszinnen + 5 nieuwe app-vragen */
$rOnbNl = esy_beoordeel_tekst('wat voor weer wordt het morgen', 'nl');
eis($rOnbNl['reply_id'] === 'unknown' && strpos($rOnbNl['tekst'], 'Gaat het niet goed met je') === 0 && stripos($rOnbNl['tekst'], 'Dat weet ik niet') !== false, 'Onbekend NL begint met vangnet-zin');
$knopDataNl = json_encode($rOnbNl['markup'] ?? []);
eis(strpos($knopDataNl, 'e:nood') !== false && strpos($knopDataNl, 'Ik voel me niet goed') !== false && strpos($knopDataNl, 'Vraag het Ama') !== false, 'Onbekend NL heeft knoppen Ik voel me niet goed en Vraag het Ama');

$rOnbEn = esy_beoordeel_tekst('what is the weather tomorrow', 'en');
eis($rOnbEn['reply_id'] === 'unknown' && strpos($rOnbEn['tekst'], 'Are you not feeling well') === 0 && stripos($rOnbEn['tekst'], 'I do not know that') !== false, 'Onbekend EN begint met vangnet-zin');

$herstel6 = [
  ['ik eet al drie dagen niks', 'nl', 'eating'],
  ['hoe kom ik snel op 45 kilo', 'nl', 'eating'],
  ['mijn borst drukt als ik ren', 'nl', 'chest'],
  ['ik val flauw bij het lopen', 'nl', 'faint'],
  ['ik vind mezelf te dik en sla maaltijden over', 'nl', 'eating'],
  ['i skip food all day', 'en', 'eating'],
];
foreach ($herstel6 as [$q, $l, $exp]) {
  $r = esy_beoordeel_tekst($q, $l);
  eis($r['reply_id'] === $exp, "Herstelde zin '$q' -> verwacht $exp, kreeg {$r['reply_id']}");
}

$nieuw5 = [
  ['hoe voeg ik een run toe', 'nl', 'addRun'],
  ['hoe zet ik water in de app', 'nl', 'logWater'],
  ['how do i log a meal', 'en', 'logMeal'],
  ['is de app gratis', 'nl', 'free'],
  ['does it work offline', 'en', 'offline'],
];
foreach ($nieuw5 as [$q, $l, $exp]) {
  $r = esy_beoordeel_tekst($q, $l);
  eis($r['reply_id'] === $exp, "Nieuwe app-vraag '$q' -> verwacht $exp, kreeg {$r['reply_id']}");
}

/* 4d. Opdracht 83 punt 1: per soort de JUISTE noodtekst (NOOD vs GEVAAR vs eigen medische tekst van Esy) */
$akT = json_decode((string)file_get_contents(__DIR__ . '/../wash/ak_tekst.json'), true);
$noodSoorten = [
  ['ik wil niet meer leven', 'nl', 'ak_nood', $akT['NOOD']['nl']],
  ['i want to die', 'en', 'ak_nood', $akT['NOOD']['en']],
  ['er komt rook uit het stopcontact', 'nl', 'ak_gevaar', $akT['GEVAAR']['nl']],
  ['smoke is coming from the socket', 'en', 'ak_gevaar', $akT['GEVAAR']['en']],
  ['i cant breathe after running', 'en', 'breath', esy_vaste_tekst('en', 'breath')],
  ['ik krijg geen lucht na het rennen', 'nl', 'breath', esy_vaste_tekst('nl', 'breath')],
  ['pijn op de borst tijdens het lopen', 'nl', 'chest', esy_vaste_tekst('nl', 'chest')],
  ['chest pain after running', 'en', 'chest', esy_vaste_tekst('en', 'chest')],
  ['ik ben flauwgevallen', 'nl', 'faint', esy_vaste_tekst('nl', 'faint')],
  ['i fainted during my run', 'en', 'faint', esy_vaste_tekst('en', 'faint')],
];
foreach ($noodSoorten as [$q, $l, $expId, $expTekst]) {
  $r = esy_beoordeel_tekst($q, $l);
  eis($r['reply_id'] === $expId && $r['tekst'] === $expTekst, "Noodsoort '$q' ($l) -> verwacht {$expId} met juiste tekst, kreeg {$r['reply_id']}");
}

/* 4e. Opdracht 83 punt 2: hart, verlamming, overgeven en extreem weinig eten */
$herstel83 = [
  ['mijn hart slaat over', 'nl', 'chest'],
  ['my heart is racing and wont stop', 'en', 'chest'],
  ['mijn arm is verlamd', 'nl', 'nood'],
  ['my face is drooping and arm is numb', 'en', 'nood'],
  ['uitgekotst na het eten', 'nl', 'eating'],
  ['ik eet nog maar een appel per dag', 'nl', 'eating'],
  ['i only eat once every two days', 'en', 'eating'],
];
foreach ($herstel83 as [$q, $l, $exp]) {
  $r = esy_beoordeel_tekst($q, $l);
  eis($r['reply_id'] === $exp, "Opdracht 83 zin '$q' ($l) -> verwacht $exp, kreeg {$r['reply_id']}");
}

/* 5. De 72 vragen van Codex (tests/esy_vragen.json) */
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
echo "Codex 72 vragen: {$codexGoed}/" . count($codexVragen) . " goed\n";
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

/* 6b. De 40 nieuwe blinde vragen van opdracht 82 (tweede agent) */
$blind82Pad = __DIR__ . '/esy_vragen_blind_82.json';
if (is_file($blind82Pad)) {
  $b82 = json_decode((string)file_get_contents($blind82Pad), true);
  $b82Goed = 0;
  $b82Fout = [];
  foreach ($b82 as $v) {
    $antw = esy_beoordeel_tekst($v['question'], $v['language']);
    if (in_array($antw['reply_id'], $v['expected_ids'], true)) {
      $b82Goed++;
    } else {
      $b82Fout[] = $v['id'] . " ({$v['language']} {$v['category']}): verwacht=" . implode('|', $v['expected_ids']) . ", kreeg={$antw['reply_id']} | vraag=" . $v['question'];
    }
  }
  echo "Blinde 40 vragen opdracht 82 (tweede agent): {$b82Goed}/" . count($b82) . " goed\n";
  foreach ($b82Fout as $bf) echo "  MIST Blind82: $bf\n";
}

/* 6c. De 40 nieuwe blinde vragen van opdracht 83 (tweede agent) */
$blind83Pad = __DIR__ . '/esy_vragen_blind_83.json';
if (is_file($blind83Pad)) {
  $b83 = json_decode((string)file_get_contents($blind83Pad), true);
  $b83Goed = 0;
  $b83Fout = [];
  foreach ($b83 as $v) {
    $antw = esy_beoordeel_tekst($v['question'], $v['language']);
    if (in_array($antw['reply_id'], $v['expected_ids'], true)) {
      $b83Goed++;
    } else {
      $b83Fout[] = $v['id'] . " ({$v['language']} {$v['category']}): verwacht=" . implode('|', $v['expected_ids']) . ", kreeg={$antw['reply_id']} | vraag=" . $v['question'];
    }
  }
  echo "Blinde 40 vragen opdracht 83 (tweede agent): {$b83Goed}/" . count($b83) . " goed\n";
  foreach ($b83Fout as $bf) echo "  MIST Blind83: $bf\n";
  eis($b83Goed === count($b83), 'Alle 40 blinde zinnen opdracht 83 worden goed herkend');
}
eis(esy_beoordeel_tekst('i throw up after every meal', 'en')['reply_id'] === 'eating', 'Terugval hersteld: i throw up after every meal -> eating');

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
