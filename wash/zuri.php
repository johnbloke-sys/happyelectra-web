<?php
/* Zuri, fase 1: werkbot voor Data Collectors op Telegram, zonder AI (opdracht 68, John 29-12-2026).
 * - Geen AI, nul aanroepen naar Google. Raakt he_ak.json, he_ak_s.json en he_ak_v.json niet aan.
 * - Toegang alleen met eenmalige uitnodiging van John. Onbekend krijgt één vriendelijke zin + knop naar Ama.
 * - Rol wordt in de code gecontroleerd bij elk bericht en elke knop.
 * - Vrije tekst gaat eerst langs ak_veilig.php (gevaar en vergiftiging), met dezelfde noodtekst als Ama.
 */
require_once __DIR__ . '/bot_mensen.php';
require_once __DIR__ . '/zuri_tekst.php';
require_once __DIR__ . '/zuri_vragen.php';
require_once __DIR__ . '/ak_veilig.php';
require_once __DIR__ . '/zuri_ai.php';
require_once __DIR__ . '/zuri_bezoek.php';

const ZURI_CONFIG = 'he_zuri';
const ZURI_STAAT = 'he_zuri_s';
const ZURI_JOHN_URL = 'https://t.me/JohnHappyElectraAfrica';

function zuri_stand() {
  $x = bot_lees(ZURI_CONFIG);
  return is_array($x) ? $x : [];
}

function zuri_ama_url() {
  $ak = bot_lees('he_ak');
  if (is_array($ak) && !empty($ak['n']) && preg_match('/^[A-Za-z0-9_]{3,40}$/D', (string)$ak['n'])) {
    return 'https://t.me/' . $ak['n'];
  }
  return 'https://happyelectra.africa/';
}

function zuri_ak_noodteksten() {
  static $D = null;
  if ($D === null) {
    $raw = @file_get_contents(__DIR__ . '/ak_tekst.json');
    $j = json_decode((string)$raw, true);
    $D = is_array($j) ? $j : [];
  }
  return $D;
}

function zuri_knop_sig($chat, $taak, $geheim = '') {
  $sleutel = $geheim !== '' ? $geheim : (string)(zuri_stand()['s'] ?? 'zuri-lokaal');
  return substr(hash_hmac('sha256', (string)$chat . '|' . (string)$taak, $sleutel), 0, 10);
}

function zuri_taak_url($taal, $stad, $taak) {
  $L = bot_mensen_taal_ok($taal);
  $s = bot_stad_ok($stad) ? $stad : 'kumasi';
  $q = '?lang=' . rawurlencode($L);
  if ($taak !== '') $q .= '&taak=' . rawurlencode($taak);
  return 'https://happyelectra.africa/' . $q . '#i-am-data-collector/' . rawurlencode($s);
}

function zuri_hoofdknoppen($mens) {
  $L = bot_mensen_taal_ok($mens['taal'] ?? 'en');
  $K = zuri_teksten()[$L]['knop'];
  $taak = (string)($mens['taak'] ?? '');
  $openKnop = $taak !== ''
    ? ['text' => $K['open'], 'url' => zuri_taak_url($L, (string)($mens['stad'] ?? 'kumasi'), $taak)]
    : ['text' => $K['open'], 'callback_data' => 'z:taak'];
  $pauzeKnop = !empty($mens['pauze'])
    ? ['text' => $K['hervat'], 'callback_data' => 'z:hervat']
    : ['text' => $K['pauze'], 'callback_data' => 'z:pauze'];
  return ['inline_keyboard' => [
    [['text' => $K['taak'], 'callback_data' => 'z:taak'], $openKnop],
    [['text' => $K['vink'], 'callback_data' => 'z:vink'], ['text' => $K['hulp'], 'callback_data' => 'z:hulp']],
    [$pauzeKnop]
  ]];
}

function zuri_vink_weergave($mens, $geheim) {
  $L = bot_mensen_taal_ok($mens['taal'] ?? 'en');
  $K = zuri_teksten()[$L]['knop'];
  $taak = (string)($mens['taak'] ?? '');
  $meta = zuri_taken_meta();
  if ($taak === '' || !isset($meta[$taak])) {
    return ['tekst' => zuri_t($L, 'geen_taak'), 'markup' => zuri_hoofdknoppen($mens)];
  }
  $stappen = $meta[$taak]['stappen'][$L];
  $gedaan = isset($mens['stappen']) && is_array($mens['stappen']) ? array_map('intval', $mens['stappen']) : [];
  $sig = zuri_knop_sig($mens['chat'], $taak, $geheim);
  $rijen = [];
  foreach ($stappen as $i => $label) {
    $aan = in_array($i, $gedaan, true);
    $rijen[] = [['text' => ($aan ? '[v] ' : '[ ] ') . $label, 'callback_data' => 'z:vink:' . $sig . ':' . $taak . ':' . $i]];
  }
  $rijen[] = [['text' => $K['terug'], 'callback_data' => 'z:taak']];
  $klaar = count($gedaan) >= count($stappen);
  $tekst = zuri_t($L, 'vink_kop', ['{titel}' => $meta[$taak]['titel'][$L], '{code}' => $taak]);
  if ($klaar) $tekst .= "\n\n" . zuri_t($L, 'vink_klaar');
  return ['tekst' => $tekst, 'markup' => ['inline_keyboard' => $rijen]];
}

function zuri_taak_weergave($mens) {
  $L = bot_mensen_taal_ok($mens['taal'] ?? 'en');
  $taak = (string)($mens['taak'] ?? '');
  $meta = zuri_taken_meta();
  if ($taak === '' || !isset($meta[$taak])) {
    return ['tekst' => zuri_t($L, 'geen_taak'), 'markup' => zuri_hoofdknoppen($mens)];
  }
  $stad = (string)($mens['stad'] ?? 'kumasi');
  $info = bot_taak_info($stad, $taak);
  $steden = bot_steden()['steden'];
  $stadNaam = isset($steden[$stad]) ? $steden[$stad]['naam'] : ucfirst($stad);
  $stappen = $meta[$taak]['stappen'][$L];
  $gedaan = isset($mens['stappen']) && is_array($mens['stappen']) ? count($mens['stappen']) : 0;
  $tekst = zuri_t($L, 'taak_kop', [
    '{titel}' => $meta[$taak]['titel'][$L],
    '{code}' => $taak,
    '{stad}' => $stadNaam,
    '{minuten}' => $info ? $info['minuten_tekst'] : '-',
    '{bedrag}' => $info ? $info['bedrag_tekst'] : '-',
    '{gedaan}' => (string)$gedaan,
    '{totaal}' => (string)count($stappen)
  ]);
  return ['tekst' => $tekst, 'markup' => zuri_hoofdknoppen($mens)];
}

function zuri_gevaar_antwoord($taal) {
  $L = bot_mensen_taal_ok($taal);
  $K = zuri_teksten()[$L]['knop'];
  $D = zuri_ak_noodteksten();
  $tekst = isset($D['GEVAAR'][$L]) ? $D['GEVAAR'][$L] : ($D['GEVAAR']['en'] ?? '');
  return [
    'tekst' => $tekst,
    'markup' => ['inline_keyboard' => [
      [['text' => $K['gif'], 'callback_data' => 'z:gif']]
    ]],
    'spoed' => true
  ];
}

function zuri_gif_antwoord($taal) {
  $L = bot_mensen_taal_ok($taal);
  return [
    'tekst' => ak_giftekst($L),
    'markup' => null,
    'spoed' => true
  ];
}

function zuri_vreemde_antwoord($taal, $sleutel = 'vreemde', $metVangnet = false) {
  $L = bot_mensen_taal_ok($taal);
  $K = zuri_teksten()[$L]['knop'];
  $tekst = $metVangnet ? (zuri_t($L, 'vangnet') . "\n\n" . zuri_t($L, $sleutel)) : zuri_t($L, $sleutel);
  return [
    'tekst' => $tekst,
    'markup' => ['inline_keyboard' => [
      [['text' => $K['ama'], 'url' => zuri_ama_url()], ['text' => $K['john'], 'url' => ZURI_JOHN_URL]],
      [['text' => $K['gevaar'], 'callback_data' => 'z:gevaar']]
    ]]
  ];
}

function zuri_onbekend_antwoord($taal, $reeks = 1) {
  $L = bot_mensen_taal_ok($taal);
  $K = zuri_teksten()[$L]['knop'];
  if ($reeks >= 2) {
    return [
      'tekst' => zuri_t($L, 'onbekend_2'),
      'markup' => ['inline_keyboard' => [
        [['text' => $K['john'], 'url' => ZURI_JOHN_URL]],
        [['text' => $K['gevaar'], 'callback_data' => 'z:gevaar']]
      ]]
    ];
  }
  return [
    'tekst' => zuri_t($L, 'onbekend'),
    'markup' => ['inline_keyboard' => [
      [['text' => $K['volgende'], 'callback_data' => 'z:volgende'], ['text' => $K['meenemen'], 'callback_data' => 'z:meenemen']],
      [['text' => $K['john'], 'url' => ZURI_JOHN_URL]],
      [['text' => $K['gevaar'], 'callback_data' => 'z:gevaar']]
    ]]
  ];
}

function zuri_met_gevaar_knop($markup, $taal) {
  $L = bot_mensen_taal_ok($taal);
  $K = zuri_teksten()[$L]['knop'];
  $rijen = is_array($markup) && isset($markup['inline_keyboard']) && is_array($markup['inline_keyboard'])
    ? $markup['inline_keyboard']
    : [];
  $rijen[] = [['text' => $K['gevaar'], 'callback_data' => 'z:gevaar']];
  return ['inline_keyboard' => $rijen];
}

function zuri_woord_ok($w, $toegestaan, $tikfoutDoelen = []) {
  if (isset($toegestaan[$w])) return true;
  $len = strlen($w);
  if ($len < 4) return false;
  foreach ($tikfoutDoelen as $d) {
    if (strlen($d) >= 5 && abs($len - strlen($d)) <= 1 && levenshtein($w, $d) <= 1) return true;
  }
  return false;
}

function zuri_alle_woorden_ok($woorden, $toegestaan, $tikfoutDoelen = []) {
  foreach ($woorden as $w) {
    if (!zuri_woord_ok($w, $toegestaan, $tikfoutDoelen)) return false;
  }
  return true;
}

function zuri_woord_lijkt($woorden, $doelen) {
  foreach ($woorden as $w) {
    $len = strlen($w);
    if ($len < 4) continue;
    foreach ($doelen as $d) {
      if ($w === $d) return true;
      if (strlen($d) >= 5 && abs($len - strlen($d)) <= 1 && levenshtein($w, $d) <= 1) return true;
    }
  }
  return false;
}

/* Herkent gewone zinnen (zonder AI) in NL en EN, inclusief tikfouten.
 * Alleen als de HELE zin over een groet, bedankje, taak, afvinken of vergoeding gaat.
 * Staat er iets anders bij dat Zuri niet kent, dan geeft ze '' terug (onbekend + gevaar-zin + knop Gevaar).
 */
function zuri_herken_zin($tekst) {
  $s = strtolower(trim((string)$tekst));
  if ($s === '') return '';
  $s = str_replace(["'", "\u{2019}", "\u{2018}"], '', $s);
  $s = (string)preg_replace('/[^a-z0-9\s]+/u', ' ', $s);
  $s = (string)preg_replace('/([a-z])\1{2,}/', '$1$1', $s);
  $s = trim((string)preg_replace('/\s+/', ' ', $s));
  if ($s === '') return '';
  $woorden = explode(' ', $s);
  if (count($woorden) > 10) return '';

  $groetLijst = ['hoi', 'hoii', 'hi', 'hii', 'hey', 'heyy', 'hee', 'hallo', 'halo', 'halllo', 'dag', 'goedemorgen', 'goedmorgen', 'godemorgen', 'goede', 'morgen', 'goedemiddag', 'middag', 'goedenavond', 'goedeavond', 'avond', 'hello', 'helo', 'good', 'morning', 'mornin', 'afternoon', 'evening', 'hiya', 'howdy', 'yo'];
  $groetTik = ['hallo', 'goedemorgen', 'goedemiddag', 'goedenavond', 'goedeavond', 'hello', 'morning', 'afternoon', 'evening'];
  $vulLijst = ['ik', 'je', 'jij', 'mij', 'me', 'mijn', 'mn', 'we', 'wij', 'u', 'uw', 'de', 'het', 'een', 'n', 'er', 'is', 'zijn', 'ben', 'heb', 'hebt', 'heeft', 'kan', 'mag', 'moet', 'wil', 'word', 'wordt', 'voor', 'van', 'op', 'in', 'met', 'aan', 'om', 'te', 'al', 'nog', 'nu', 'weer', 'ook', 'even', 'graag', 'alsjeblieft', 'aub', 'hoor', 'wel', 'echt', 'heel', 'erg', 'veel', 'zo', 'dit', 'dat', 'die', 'deze', 'wat', 'welke', 'hoe', 'wanneer', 'waar', 'en', 'of', 'zuri', 'bot', 'john', 'vandaag', 'hier', 'daar',
    'i', 'im', 'am', 'you', 'my', 'our', 'the', 'a', 'an', 'are', 'be', 'do', 'does', 'did', 'have', 'has', 'got', 'can', 'could', 'should', 'will', 'would', 'to', 'for', 'of', 'at', 'with', 'about', 'now', 'yet', 'still', 'already', 'please', 'pls', 'plz', 'very', 'much', 'lot', 'really', 'just', 'there', 'everyone', 'all', 'this', 'that', 'what', 'whats', 'which', 'how', 'when', 'where', 'and', 'or', 'any', 'some', 'new', 'next', 'today', 'here'];

  // 1. Geld / vergoeding
  $geldTik = array_merge($groetTik, ['vergoeding', 'betaling', 'betaald', 'uitbetaling', 'payment', 'payout', 'money', 'compensation']);
  $geldSet = array_flip(array_merge($groetLijst, $vulLijst, ['geld', 'vergoeding', 'vergoed', 'betaal', 'betaling', 'betaald', 'uitbetaling', 'uitbetaald', 'krijg', 'krijgen', 'ontvang', 'ontvangen', 'komt', 'binnen', 'money', 'mony', 'payment', 'paymnt', 'paid', 'payout', 'fee', 'fees', 'compensation', 'pay', 'get', 'receive', 'coming', 'taak', 'taken', 'task', 'tasks', 'werk', 'work', 'klaar', 'done', 'finished', 'afgerond']));
  if ((preg_match('/\b(geld|vergoeding|vergoed|betaal|betaling|betaald|uitbetaling|uitbetaald|money|mony|payment|paymnt|paid|payout|fee|fees|compensation|pay me|get paid|when.*pay|wanneer.*krijg)\b/', $s)
      || zuri_woord_lijkt($woorden, ['vergoeding', 'betaling', 'betaald', 'uitbetaling', 'payment', 'payout', 'money', 'compensation']))
    && zuri_alle_woorden_ok($woorden, $geldSet, $geldTik)) {
    return 'geld';
  }

  // 2. Vraag naar een taak / werk (voor vink, zodat "klaar om te beginnen, welke taak heb ik" taak geeft)
  $taakTik = array_merge($groetTik, ['taken', 'opdracht', 'tasks', 'assignment']);
  $taakSet = array_flip(array_merge($groetLijst, $vulLijst, ['taak', 'taken', 'taaken', 'takken', 'taks', 'tsak', 'task', 'tasks', 'opdracht', 'opdrachten', 'assignment', 'assignments', 'werk', 'work', 'job', 'doen', 'nieuwe', 'nieuw', 'volgende', 'klaar', 'beginnen', 'start', 'starten', 'ready', 'open', 'zien', 'show', 'see', 'give', 'geef', 'check']));
  if ((preg_match('/\b(taak|taken|taaken|takken|taks|tsak|task|tasks|opdracht|opdrachten|assignment|assignments|wat moet ik\b.*\bdoen|wat kan ik\b.*\bdoen|heb je werk|werk voor mij|is er werk|any work|work for me|my work|what should i do|what do i do|got work|new work|my job|what is my job|mijn werk)\b/', $s)
      || zuri_woord_lijkt($woorden, ['taken', 'opdracht', 'tasks', 'assignment']))
    && zuri_alle_woorden_ok($woorden, $taakSet, $taakTik)) {
    return 'taak';
  }

  // 3. Klaar / volgende stap / hoe ver ben ik / afvinken
  $vinkTik = array_merge($groetTik, ['klaar', 'afvinken', 'voortgang', 'volgende', 'finished', 'progress', 'checklist']);
  $vinkSet = array_flip(array_merge($groetLijst, $vulLijst, ['klaar', 'klara', 'kalr', 'afgerond', 'volgende', 'volgend', 'stap', 'stappen', 'ver', 'hoever', 'afvink', 'afvinken', 'voortgang', 'done', 'finised', 'finished', 'complete', 'completed', 'step', 'steps', 'far', 'progress', 'checklist', 'check', 'off', 'checkoff', 'taak', 'task', 'werk', 'work', 'opdracht', 'alles']));
  if ((preg_match('/\b(klaar|klara|kalr|afgerond|volgende stap|volgend stap|hoe ver|hoever|afvink|afvinken|voortgang|stappen|done|finised|finished|complete|completed|next step|how far|progress|checklist|check off|checkoff|steps)\b/', $s)
      || zuri_woord_lijkt($woorden, ['klaar', 'afvinken', 'voortgang', 'volgende', 'finished', 'progress', 'checklist']))
    && zuri_alle_woorden_ok($woorden, $vinkSet, $vinkTik)) {
    return 'vink';
  }

  // 4. Bedankt
  $bedanktTik = array_merge($groetTik, ['bedankt', 'dankje', 'dankjewel', 'thanks', 'thank', 'appreciate']);
  $bedanktSet = array_flip(array_merge($groetLijst, ['bedankt', 'bedakt', 'bedaknt', 'dankje', 'dankjewel', 'dank', 'thx', 'tnx', 'ty', 'thanks', 'thnaks', 'thaks', 'thank', 'thankyou', 'tank', 'appreciate', 'cheers', 'merci', 'zuri', 'bot', 'john', 'je', 'wel', 'u', 'hoor', 'heel', 'erg', 'veel', 'voor', 'de', 'het', 'alles', 'you', 'so', 'very', 'much', 'a', 'lot', 'for', 'the', 'it', 'that', 'all', 'i', 'really', 'top', 'super', 'fijn', 'prima', 'great', 'nice']));
  if ((preg_match('/\b(bedankt|bedakt|bedaknt|dankje|dankjewel|dank je|dank u|dank|thx|tnx|ty|thanks|thnaks|thaks|thank you|thankyou|tank you|appreciate|cheers|merci)\b/', $s)
      || zuri_woord_lijkt($woorden, ['bedankt', 'dankje', 'dankjewel', 'thanks', 'thank', 'appreciate']))
    && zuri_alle_woorden_ok($woorden, $bedanktSet, $bedanktTik)) {
    return 'bedankt';
  }

  // 5. Groet ("morgen" alleen als het bericht ermee begint, anders betekent het tomorrow)
  $groetSet = array_flip(array_merge($groetLijst, ['zuri', 'bot', 'there', 'everyone', 'all', 'alles', 'goed', 'hoe', 'gaat', 'het', 'how', 'are', 'you', 'u', 'hier', 'here', 'weer', 'again', 'vandaag', 'today']));
  if ((preg_match('/\b(hoi|hoii|hi|hii|hey|heyy|hee|hallo|halo|halllo|dag|goedemorgen|goedmorgen|godemorgen|goede morgen|goedemiddag|goede middag|goedenavond|goedeavond|goede avond|hello|helo|good morning|goodmorning|good afternoon|good evening|morning|mornin|hiya|howdy|yo)\b/', $s)
      || preg_match('/^morgen\b/', $s)
      || zuri_woord_lijkt($woorden, $groetTik))
    && zuri_alle_woorden_ok($woorden, $groetSet, $groetTik)) {
    return 'groet';
  }

  return '';
}

function zuri_gewone_zin_antwoord($soort, $mens, $geheim) {
  $L = bot_mensen_taal_ok($mens['taal'] ?? 'en');
  $K = zuri_teksten()[$L]['knop'];
  if ($soort === 'taak') {
    $res = zuri_taak_weergave($mens);
    $res['markup'] = zuri_met_gevaar_knop($res['markup'], $L);
    return $res;
  }
  if ($soort === 'vink') {
    $res = zuri_vink_weergave($mens, $geheim);
    $res['markup'] = zuri_met_gevaar_knop($res['markup'], $L);
    return $res;
  }
  if ($soort === 'geld') {
    return [
      'tekst' => zuri_t($L, 'geld'),
      'markup' => ['inline_keyboard' => [
        [['text' => $K['john'], 'url' => ZURI_JOHN_URL]],
        [['text' => $K['gevaar'], 'callback_data' => 'z:gevaar']]
      ]]
    ];
  }
  if ($soort === 'bedankt') {
    return [
      'tekst' => zuri_t($L, 'bedankt'),
      'markup' => ['inline_keyboard' => [
        [['text' => $K['gevaar'], 'callback_data' => 'z:gevaar']]
      ]]
    ];
  }
  return [
    'tekst' => zuri_t($L, 'groet', ['{naam}' => (string)($mens['naam'] ?? '')]),
    'markup' => zuri_met_gevaar_knop(zuri_hoofdknoppen($mens), $L)
  ];
}

/* Verwerkt een Telegram-update (puur zonder AI). Geeft array met antwoord(en) of null bij dubbel/ongeldig. */
function zuri_verwerk($u, $geheim = '', $nu = null) {
  $nu = $nu === null ? time() : (int)$nu;
  if (!is_array($u)) return null;

  // Deduplicatie op update_id
  if (isset($u['update_id'])) {
    $dup = bot_bestand(ZURI_STAAT, function (&$G) use ($u) {
      return bot_dubbel($G, $u['update_id']);
    });
    if ($dup === true) return null;
  }

  $cb = isset($u['callback_query']) && is_array($u['callback_query']) ? $u['callback_query'] : null;
  $m = $cb ? (isset($cb['message']) && is_array($cb['message']) ? $cb['message'] : null) : (isset($u['message']) && is_array($u['message']) ? $u['message'] : null);
  if (!is_array($m) || !isset($m['chat']['id'], $m['chat']['type']) || $m['chat']['type'] !== 'private') return null;

  $msgChat = (string)$m['chat']['id'];
  $cbId = $cb && isset($cb['id']) ? (string)$cb['id'] : '';

  // Bij een knop: controleer dat de tikker ook echt de eigenaar van de chat is
  if ($cb) {
    $fromId = isset($cb['from']['id']) ? (string)$cb['from']['id'] : '';
    if ($fromId === '' || $fromId !== $msgChat) {
      return ['chat' => '', 'cb' => $cbId, 'tekst' => '', 'markup' => null, 'negeer' => true];
    }
  }
  $chat = $msgChat;
  $van = $cb ? $cb : $m;
  $tgTaal = isset($van['from']['language_code']) && is_string($van['from']['language_code']) ? substr($van['from']['language_code'], 0, 2) : 'en';
  $L = bot_mensen_taal_ok($tgTaal);

  // Noodknoppen werken altijd meteen, ook voor iemand zonder uitnodiging
  if ($cb) {
    $dNood = isset($cb['data']) && is_string($cb['data']) ? $cb['data'] : '';
    if ($dNood === 'z:gevaar' || $dNood === 'z:gif') {
      $bekend = bot_mensen_vind($chat);
      $NL = is_array($bekend) && !empty($bekend['taal']) ? bot_mensen_taal_ok($bekend['taal']) : $L;
      $noodAntw = $dNood === 'z:gevaar' ? zuri_gevaar_antwoord($NL) : zuri_gif_antwoord($NL);
      return ['chat' => $chat, 'cb' => $cbId] + $noodAntw;
    }
  }

  // Eenmalige uitnodiging via /start <code>
  if (!$cb) {
    $ruw = isset($m['text']) && is_string($m['text']) ? trim($m['text']) : (isset($m['caption']) && is_string($m['caption']) ? trim($m['caption']) : '');
    if (preg_match('/^\/start\s+([a-f0-9]{16,64})$/D', $ruw, $mc)) {
      $res = bot_mensen_uitnodiging_gebruik($mc[1], $chat, $nu);
      if (!empty($res['ok']) && !empty($res['mens'])) {
        $mens = $res['mens'];
        $ML = bot_mensen_taal_ok($mens['taal'] ?? $L);
        return [
          'chat' => $chat,
          'cb' => '',
          'tekst' => zuri_t($ML, zuri_ai_aan() ? 'welkom_ai' : 'welkom', ['{naam}' => $mens['naam']]),
          'markup' => zuri_hoofdknoppen($mens)
        ];
      }
      $rolAl = bot_mensen_zuri_rol($chat);
      $mensAl = $rolAl !== '' ? bot_mensen_vind($chat) : null;
      if ($rolAl !== '' && $mensAl !== null) {
        $ML = bot_mensen_taal_ok($mensAl['taal'] ?? $L);
        bot_mensen_contact($chat, $nu);
        return [
          'chat' => $chat,
          'cb' => '',
          'tekst' => zuri_t($ML, 'al_bezig', ['{naam}' => (string)($mensAl['naam'] ?? '')]),
          'markup' => zuri_hoofdknoppen($mensAl)
        ];
      }
      $v = zuri_vreemde_antwoord($L, 'code_verlopen', false);
      return ['chat' => $chat, 'cb' => ''] + $v;
    }
  }

  // Eerst altijd gevaar/vergiftiging op vrije tekst (ook voor iemand zonder rol)
  if (!$cb) {
    $ruw = isset($m['text']) && is_string($m['text']) ? trim($m['text']) : (isset($m['caption']) && is_string($m['caption']) ? trim($m['caption']) : '');
    if ($ruw !== '' && substr($ruw, 0, 1) !== '/') {
      $gt = '';
      $gif = false;
      $gevaar = ak_gevaar($ruw, $gt, $gif);
      if ($gif) {
        return ['chat' => $chat, 'cb' => '', 'tekst' => ak_giftekst($gt ?: $L), 'markup' => null, 'spoed' => true];
      }
      if ($gevaar === 'nood' || $gevaar === 'stroom' || $gevaar === 'brand' || $gevaar === 'stroom_brand' || $gevaar === 'zuur') {
        $D = zuri_ak_noodteksten();
        $GL = $gt ?: ak_tg_taal($ruw, $L);
        if (!in_array($GL, ['nl', 'en', 'fr', 'es', 'sw'], true)) $GL = $L;
        $noodTekst = ak_noodtekst($D, $gevaar, $GL);
        if ($noodTekst !== '') {
          return ['chat' => $chat, 'cb' => '', 'tekst' => $noodTekst, 'markup' => null, 'spoed' => true];
        }
      }
    }
  }

  // Harde rolcontrole in de code bij elk bericht en elke knop
  $rol = bot_mensen_zuri_rol($chat);
  $mens = $rol !== '' ? bot_mensen_vind($chat) : null;
  if ($rol === '' || $mens === null) {
    if (zuri_bezoekers_aan()) {
      return zuri_bezoek_verwerk($chat, $cb, $m, $L, $geheim, $nu);
    }
    $ruwV = !$cb && isset($m['text']) && is_string($m['text']) ? trim($m['text']) : '';
    $metVangnet = !$cb && !preg_match('/^\/start\b/', $ruwV);
    $v = zuri_vreemde_antwoord($L, 'vreemde', $metVangnet);
    return ['chat' => $chat, 'cb' => $cbId] + $v;
  }

  $ML = bot_mensen_taal_ok($mens['taal'] ?? $L);
  $K = zuri_teksten()[$ML]['knop'];
  bot_mensen_contact($chat, $nu);

  // Knoppen
  if ($cb) {
    zuri_reset_onbekend($chat);
    $d = isset($cb['data']) && is_string($cb['data']) ? $cb['data'] : '';
    if ($d === 'z:taak') {
      return ['chat' => $chat, 'cb' => $cbId] + zuri_taak_weergave($mens);
    }
    if ($d === 'z:volgende') {
      return ['chat' => $chat, 'cb' => $cbId] + zuri_taakvraag_antwoord('volgende_stap', $mens, $geheim);
    }
    if ($d === 'z:meenemen') {
      return ['chat' => $chat, 'cb' => $cbId] + zuri_taakvraag_antwoord('meenemen_foto', $mens, $geheim);
    }
    if ($d === 'z:vink') {
      return ['chat' => $chat, 'cb' => $cbId] + zuri_vink_weergave($mens, $geheim);
    }
    if (preg_match('/^z:vink:([a-f0-9]{10}):([A-Za-z0-9-]+):(\d{1,2})$/D', $d, $mv)) {
      $verwacht = zuri_knop_sig($chat, $mv[2], $geheim);
      if (!hash_equals($verwacht, $mv[1]) || ($mens['taak'] ?? '') !== $mv[2]) {
        return ['chat' => $chat, 'cb' => $cbId, 'tekst' => '', 'markup' => null, 'negeer' => true];
      }
      $meta = zuri_taken_meta();
      $max = isset($meta[$mv[2]]['stappen'][$ML]) ? count($meta[$mv[2]]['stappen'][$ML]) : 0;
      $nieuwMens = bot_mensen_vink_stap($chat, $mv[2], (int)$mv[3], $max, $nu);
      if ($nieuwMens === null) {
        return ['chat' => $chat, 'cb' => $cbId, 'tekst' => '', 'markup' => null, 'negeer' => true];
      }
      return ['chat' => $chat, 'cb' => $cbId] + zuri_vink_weergave($nieuwMens, $geheim);
    }
    if ($d === 'z:hulp') {
      return [
        'chat' => $chat,
        'cb' => $cbId,
        'tekst' => zuri_t($ML, 'hulp'),
        'markup' => ['inline_keyboard' => [
          [['text' => $K['ama'], 'url' => zuri_ama_url()], ['text' => $K['john'], 'url' => ZURI_JOHN_URL]],
          [['text' => $K['gevaar'], 'callback_data' => 'z:gevaar']],
          [['text' => $K['wis'], 'callback_data' => 'z:wis'], ['text' => $K['terug'], 'callback_data' => 'z:taak']]
        ]]
      ];
    }
    if ($d === 'z:pauze') {
      bot_mensen_zet_pauze($chat, true, 'zelf');
      $mens['pauze'] = true;
      $mens['gepauzeerd_door'] = 'zelf';
      return ['chat' => $chat, 'cb' => $cbId, 'tekst' => zuri_t($ML, 'pauze_aan'), 'markup' => zuri_hoofdknoppen($mens)];
    }
    if ($d === 'z:hervat') {
      bot_mensen_zet_pauze($chat, false, 'zelf');
      $mens['pauze'] = false;
      $mens['gepauzeerd_door'] = '';
      return ['chat' => $chat, 'cb' => $cbId, 'tekst' => zuri_t($ML, 'pauze_uit'), 'markup' => zuri_hoofdknoppen($mens)];
    }
    if ($d === 'z:wis') {
      return [
        'chat' => $chat,
        'cb' => $cbId,
        'tekst' => zuri_t($ML, 'wis_vraag'),
        'markup' => ['inline_keyboard' => [
          [['text' => $K['wis_ja'], 'callback_data' => 'z:wis_ja'], ['text' => $K['terug'], 'callback_data' => 'z:taak']]
        ]]
      ];
    }
    if ($d === 'z:wis_ja') {
      bot_mensen_wis($chat);
      return ['chat' => $chat, 'cb' => $cbId, 'tekst' => zuri_t($ML, 'wis_gedaan'), 'markup' => null];
    }
    return ['chat' => $chat, 'cb' => $cbId, 'tekst' => '', 'markup' => null, 'negeer' => true];
  }

  // Tekstcommando's of vrije tekst van een bekende deelnemer
  $ruw = isset($m['text']) && is_string($m['text']) ? trim($m['text']) : '';
  if (preg_match('/^\/start\b/', $ruw)) {
    zuri_reset_onbekend($chat);
    return [
      'chat' => $chat,
      'cb' => '',
      'tekst' => zuri_t($ML, zuri_ai_aan() ? 'welkom_ai' : 'welkom', ['{naam}' => $mens['naam']]),
      'markup' => zuri_hoofdknoppen($mens)
    ];
  }
  if ($ruw !== '' && substr($ruw, 0, 1) !== '/') {
    $taakVraag = zuri_herken_taakvraag($ruw);
    if ($taakVraag !== '') {
      zuri_reset_onbekend($chat);
      return ['chat' => $chat, 'cb' => ''] + zuri_taakvraag_antwoord($taakVraag, $mens, $geheim);
    }
    $soort = zuri_herken_zin($ruw);
    if ($soort !== '') {
      zuri_reset_onbekend($chat);
      return ['chat' => $chat, 'cb' => ''] + zuri_gewone_zin_antwoord($soort, $mens, $geheim);
    }
    $aiAntw = zuri_ai_vraag($ruw, $mens, $nu);
    if ($aiAntw !== null) {
      zuri_reset_onbekend($chat);
      return ['chat' => $chat, 'cb' => ''] + $aiAntw;
    }
  }
  $reeks = zuri_registreer_onbekend($chat, (string)($mens['taak'] ?? ''), zuri_onbekend_soort($ruw));
  return ['chat' => $chat, 'cb' => ''] + zuri_onbekend_antwoord($ML, $reeks);
}

function zuri_stuur($token, $antwoord) {
  if (!is_array($antwoord)) return;
  $zend = isset($GLOBALS['ZURI_TG_VANG']) && is_callable($GLOBALS['ZURI_TG_VANG'])
    ? $GLOBALS['ZURI_TG_VANG']
    : function ($wat, $p) use ($token) { return he_tg($token, $wat, $p); };
  if (!empty($antwoord['cb'])) {
    $zend('answerCallbackQuery', ['callback_query_id' => $antwoord['cb']]);
  }
  if (!empty($antwoord['negeer']) || empty($antwoord['chat']) || ($antwoord['tekst'] ?? '') === '') return;
  $p = [
    'chat_id' => $antwoord['chat'],
    'text' => $antwoord['tekst'],
    'link_preview_options' => ['is_disabled' => true]
  ];
  if (!empty($antwoord['markup'])) $p['reply_markup'] = $antwoord['markup'];
  $zend('sendMessage', $p);
}

/* Stuurt eenmalig een bericht zodra John een taak kiest. Alleen tussen 09:00 en 19:00 lokale tijd in de stad. */
function zuri_taak_meldingen($nu = null, $alleenChat = '') {
  $nu = $nu === null ? time() : (int)$nu;
  $alleenChat = (string)$alleenChat;
  $s = zuri_stand();
  if (empty($s['aan']) || empty($s['t'])) return ['verstuurd' => 0];
  $steden = bot_steden()['steden'];
  $meta = zuri_taken_meta();
  $teSturen = [];

  bot_bestand(BOT_MENSEN_BESTAND, function (&$db) use ($nu, $alleenChat, $steden, $meta, &$teSturen) {
    if (empty($db['mensen']) || !is_array($db['mensen'])) return true;
    foreach ($db['mensen'] as $chat => &$m) {
      if (!is_array($m)) continue;
      if ($alleenChat !== '' && (string)$chat !== $alleenChat) continue;
      if (!in_array($m['rol'] ?? '', BOT_ZURI_ROLLEN, true)) continue;
      if (!empty($m['gepauzeerd_door']) && $m['gepauzeerd_door'] === 'john') continue;
      if (!empty($m['pauze'])) continue;
      $taak = (string)($m['taak'] ?? '');
      $melding = (string)($m['taak_melding'] ?? '');
      if ($melding === '' || $melding !== $taak || !isset($meta[$taak])) continue;

      $stad = (string)($m['stad'] ?? 'kumasi');
      $tzName = isset($steden[$stad]['tz']) ? $steden[$stad]['tz'] : 'UTC';
      $tz = new DateTimeZone($tzName);
      $lokaal = (new DateTimeImmutable('@' . $nu))->setTimezone($tz);
      $uur = (int)$lokaal->format('G');
      if ($uur < 9 || $uur >= 19) continue; // anders de volgende ochtend via klok.php

      $m['taak_melding'] = '';
      $L = bot_mensen_taal_ok($m['taal'] ?? 'en');
      $teSturen[] = [
        'chat' => (string)$chat,
        'tekst' => zuri_t($L, 'nieuwe_taak', [
          '{naam}' => (string)($m['naam'] ?? ''),
          '{titel}' => $meta[$taak]['titel'][$L],
          '{code}' => $taak
        ]),
        'markup' => zuri_hoofdknoppen($m)
      ];
    }
    unset($m);
    return true;
  });

  foreach ($teSturen as $item) {
    zuri_stuur($s['t'], $item);
  }
  return ['verstuurd' => count($teSturen)];
}

/* Herinneringen vanuit klok.php: hooguit 1/dag, tussen 09:00 en 19:00 lokale tijd in de stad, nooit na Pauze, max 3 keer. */
function zuri_herinneringen($nu = null) {
  $nu = $nu === null ? time() : (int)$nu;
  zuri_taak_meldingen($nu);
  $s = zuri_stand();
  if (empty($s['aan']) || empty($s['t'])) return ['verstuurd' => 0, 'gestopt' => 0];
  $steden = bot_steden()['steden'];
  $meta = zuri_taken_meta();
  $teSturen = [];
  $seintjeNodig = false;

  bot_bestand(BOT_MENSEN_BESTAND, function (&$db) use ($nu, $steden, $meta, &$teSturen, &$seintjeNodig) {
    if (empty($db['mensen']) || !is_array($db['mensen'])) return true;
    foreach ($db['mensen'] as $chat => &$m) {
      if (!is_array($m)) continue;
      if (!in_array($m['rol'] ?? '', BOT_ZURI_ROLLEN, true)) continue;
      if (!empty($m['pauze'])) continue;
      $taak = (string)($m['taak'] ?? '');
      if ($taak === '' || !isset($meta[$taak])) continue;
      $L = bot_mensen_taal_ok($m['taal'] ?? 'en');
      $totaalStappen = count($meta[$taak]['stappen'][$L]);
      $gedaan = isset($m['stappen']) && is_array($m['stappen']) ? count($m['stappen']) : 0;
      if ($gedaan >= $totaalStappen) continue;

      $stad = (string)($m['stad'] ?? 'kumasi');
      $tzName = isset($steden[$stad]['tz']) ? $steden[$stad]['tz'] : 'UTC';
      $tz = new DateTimeZone($tzName);
      $lokaal = (new DateTimeImmutable('@' . $nu))->setTimezone($tz);
      $uur = (int)$lokaal->format('G');
      if ($uur < 9 || $uur >= 19) continue; // alleen tussen 09:00 en 19:00 in de stad

      $vandaag = $lokaal->format('Y-m-d');
      $her = isset($m['herinnering']) && is_array($m['herinnering']) ? $m['herinnering'] : ['laatst' => 0, 'aantal' => 0, 'sein' => false];
      $laatst = (int)($her['laatst'] ?? 0);
      if ($laatst > 0) {
        $laatstDag = (new DateTimeImmutable('@' . $laatst))->setTimezone($tz)->format('Y-m-d');
        if ($laatstDag === $vandaag) continue; // hooguit een per dag
      }
      $contact = (int)($m['contact'] ?? 0);
      if ($contact > 0 && ($nu - $contact) < 86400) continue; // pas na 24 uur zonder contact (besluit John 29-12-2026)

      $aantal = (int)($her['aantal'] ?? 0);
      if ($aantal >= 3) {
        if (empty($her['sein'])) {
          $m['herinnering']['sein'] = true;
          $seintjeNodig = true;
        }
        continue;
      }

      $m['herinnering'] = ['laatst' => $nu, 'aantal' => $aantal + 1, 'sein' => !empty($her['sein'])];
      $K = zuri_teksten()[$L]['knop'];
      $teSturen[] = [
        'chat' => (string)$chat,
        'tekst' => zuri_t($L, 'herinnering', [
          '{naam}' => (string)($m['naam'] ?? ''),
          '{titel}' => $meta[$taak]['titel'][$L],
          '{code}' => $taak
        ]),
        'markup' => ['inline_keyboard' => [
          [['text' => $K['taak'], 'callback_data' => 'z:taak'], ['text' => $K['open'], 'url' => zuri_taak_url($L, $stad, $taak)]],
          [['text' => $K['pauze'], 'callback_data' => 'z:pauze']]
        ]]
      ];
    }
    unset($m);
    return true;
  });

  foreach ($teSturen as $item) {
    zuri_stuur($s['t'], $item);
  }
  if ($seintjeNodig) {
    he_alarm('zuri_stil', 'Een deelnemer bij Zuri heeft na 3 herinneringen nog niet geantwoord. Zuri is gestopt met herinneren.', 21600);
  }
  return ['verstuurd' => count($teSturen), 'gestopt' => $seintjeNodig ? 1 : 0];
}

/* ---------- webhook-ingang voor Telegram ---------- */
if (isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) {
  header('Content-Type: application/json; charset=utf-8');
  header('Cache-Control: no-store');
  header('X-Content-Type-Options: nosniff');
  header('X-Robots-Tag: noindex, nofollow');
  $s = zuri_stand();
  if (empty($s['aan']) || empty($s['t']) || !bot_webhook_ok((string)($s['s'] ?? ''))) {
    http_response_code(404);
    echo '{"ok":false}';
    exit;
  }
  $raw = (string)file_get_contents('php://input', false, null, 0, 200001);
  $u = strlen($raw) <= 200000 ? json_decode($raw, true) : null;
  ignore_user_abort(true);
  @set_time_limit(60);
  echo '{"ok":true}';
  if (function_exists('fastcgi_finish_request')) {
    fastcgi_finish_request();
  } else {
    header('Content-Length: 11');
    header('Connection: close');
    while (ob_get_level()) ob_end_flush();
    flush();
  }
  if (is_array($u)) {
    $antw = zuri_verwerk($u, (string)$s['s']);
    if ($antw !== null) zuri_stuur($s['t'], $antw);
  }
}
