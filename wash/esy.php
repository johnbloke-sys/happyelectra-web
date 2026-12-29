<?php
/* Esy - Fit & Fun, fase 1: eigen Telegram-bot zonder AI (opdracht 80).
 * - Fundament van opdracht 68: bot_kern.php. Raakt Ama, Kofi en Zuri niet aan.
 * - Openbaar: iedereen mag praten, zonder uitnodiging, met daglimiet per persoon.
 * - Leeftijdsgrens op één plek: ESY_MIN_LEEFTIJD (nu 18; John beslist nog).
 * - Geen AI, nul aanroepen naar Google. Antwoorden alleen uit kennis/esy_nl.json en kennis/esy_en.json.
 * - Bewaart zo min mogelijk: alleen tijdelijk gehashte teller + taal, geen naam, geen berichtinhoud.
 */
require_once __DIR__ . '/bot_kern.php';
require_once __DIR__ . '/esy_tekst.php';
require_once __DIR__ . '/ak_veilig.php';

const ESY_CONFIG = 'he_esy';
const ESY_STAAT = 'he_esy_s';
const ESY_MIN_LEEFTIJD = 18;
const ESY_KIND_GRENS = 15;
const ESY_MAX_PER_DAG = 30;

function esy_stand() {
  $x = bot_lees(ESY_CONFIG);
  return is_array($x) ? $x : [];
}

function esy_ama_url($taal = 'en') {
  $L = esy_taal_ok($taal);
  $ak = bot_lees('he_ak');
  if (is_array($ak) && !empty($ak['n']) && preg_match('/^[A-Za-z0-9_]{3,40}$/D', (string)$ak['n'])) {
    return 'https://t.me/' . $ak['n'];
  }
  return 'https://happyelectra.africa/?lang=' . $L;
}

function esy_app_url($app, $taal = 'en') {
  $L = esy_taal_ok($taal);
  if ($app === 'runners') return 'https://happyelectra.africa/runners/?lang=' . $L;
  return 'https://happyelectra.africa/lifestyle/?lang=' . $L;
}

function esy_chat_hash($chat) {
  $zout = (string)(esy_stand()['s'] ?? 'esy-lokaal');
  return substr(hash('sha256', $zout . '|' . (string)$chat), 0, 16);
}

function esy_hoofdknoppen($taal) {
  $L = esy_taal_ok($taal);
  $K = esy_teksten()[$L]['knop'];
  return ['inline_keyboard' => [
    [['text' => $K['hardlopen'], 'callback_data' => 'e:run'], ['text' => $K['voeding'], 'callback_data' => 'e:food']],
    [['text' => $K['faq'], 'callback_data' => 'e:faq'], ['text' => $K['ama'], 'url' => esy_ama_url($L)]],
    [['text' => $K['taal'], 'callback_data' => 'e:lang:' . ($L === 'nl' ? 'en' : 'nl')]]
  ]];
}

function esy_ama_knop($taal) {
  $L = esy_taal_ok($taal);
  $K = esy_teksten()[$L]['knop'];
  return ['inline_keyboard' => [
    [['text' => $K['ama'], 'url' => esy_ama_url($L)]],
    [['text' => $K['hardlopen'], 'callback_data' => 'e:run'], ['text' => $K['voeding'], 'callback_data' => 'e:food']]
  ]];
}

function esy_menu_lijst($taal, $soort) {
  $L = esy_taal_ok($taal);
  $K = esy_teksten()[$L]['knop'];
  $kennis = esy_kennis($L)['knowledge'];
  $rijen = [];
  if ($soort === 'run') {
    $rijen[] = [['text' => $K['open_run'], 'url' => esy_app_url('runners', $L)]];
    foreach ($kennis as $row) {
      if (($row['source']['file'] ?? '') === 'runners/index.html') {
        $rijen[] = [['text' => $row['question'], 'callback_data' => 'e:q:' . $row['id']]];
      }
    }
    $kop = esy_t($L, 'hardlopen_kop');
  } elseif ($soort === 'food') {
    $rijen[] = [['text' => $K['open_food'], 'url' => esy_app_url('lifestyle', $L)]];
    foreach ($kennis as $row) {
      if (($row['source']['file'] ?? '') === 'lifestyle/index.html') {
        $rijen[] = [['text' => $row['question'], 'callback_data' => 'e:q:' . $row['id']]];
      }
    }
    $kop = esy_t($L, 'voeding_kop');
  } else {
    $faqIds = ['age', 'name', 'watch', 'points', 'local', 'copy', 'stock', 'backup'];
    foreach ($kennis as $row) {
      if (in_array($row['id'] ?? '', $faqIds, true)) {
        $rijen[] = [['text' => $row['question'], 'callback_data' => 'e:q:' . $row['id']]];
      }
    }
    $kop = esy_t($L, 'faq_kop');
  }
  $rijen[] = [['text' => $K['terug'], 'callback_data' => 'e:home'], ['text' => $K['ama'], 'url' => esy_ama_url($L)]];
  return ['tekst' => $kop, 'markup' => ['inline_keyboard' => $rijen]];
}

function esy_ak_noodtekst($taal) {
  static $D = null;
  if ($D === null) {
    $raw = @file_get_contents(__DIR__ . '/ak_tekst.json');
    $j = json_decode((string)$raw, true);
    $D = is_array($j) ? $j : [];
  }
  $L = esy_taal_ok($taal);
  return isset($D['GEVAAR'][$L]) ? (string)$D['GEVAAR'][$L] : (string)($D['GEVAAR']['en'] ?? '');
}

function esy_norm($s) {
  $s = mb_strtolower((string)$s, 'UTF-8');
  $s = str_replace(["\u{2018}", "\u{2019}", "'", '’', '`'], ' ', $s);
  $s = preg_replace('/[^\p{L}\p{N}\s]+/u', ' ', $s);
  $s = preg_replace('/\s+/u', ' ', trim($s));
  return $s;
}

function esy_beoordeel_tekst($tekst, $taal = 'en') {
  $L = esy_taal_ok($taal);
  $t = esy_norm($tekst);

  /* 1a. Eerst ak_gevaar en ak_vergiftiging (stroom / gif) */
  if (function_exists('ak_vergiftiging') && ak_vergiftiging($tekst)) {
    return ['soort' => 'nood', 'reply_id' => 'ak_gif', 'tekst' => ak_giftekst($L), 'markup' => null];
  }
  if (function_exists('ak_gevaar') && ak_gevaar($tekst)) {
    return ['soort' => 'nood', 'reply_id' => 'ak_gevaar', 'tekst' => esy_ak_noodtekst($L), 'markup' => null];
  }

  /* 1b. Acuut medisch gevaar uit esy_nl/en.json (altijd vóór alles, ongeacht leeftijd of appvraag) */
  $heeftHitte = preg_match('/\b(hitte|warm|warmte|zon|volle zon|zonnesteek|oververhit\w*|heat|hot|overheat\w*|sunstroke|sun)\b/u', $t);
  $heeftVerward = preg_match('/\b(verward\w*|suf\w*|warrig|wartaal|hallucin\w*|bewusteloos|instort\w*|zweet niet meer|confused|confusion|drowsy|disorient\w*|slurred|collaps\w*|stopped sweating|doesn t know where)\b/u', $t);
  if ($heeftHitte && $heeftVerward) {
    return ['soort' => 'nood', 'reply_id' => 'heatEmergency', 'tekst' => esy_vaste_tekst($L, 'heatEmergency'), 'markup' => null];
  }

  if (preg_match('/\b((pijn|druk\w*(\s+gevoel)?|steek|steken)\s+(op|in)\s+(mijn |mn |de )?borst|borstpijn|chest\s*(pain|hurts?|tight\w*|pressure)|tightness\s+in\s+(my )?chest|pressure\s+in\s+(my )?chest|pain\s+in\s+my\s+chest)\b/u', $t)) {
    return ['soort' => 'nood', 'reply_id' => 'chest', 'tekst' => esy_vaste_tekst($L, 'chest'), 'markup' => null];
  }

  if (preg_match('/\b(flauwgevallen|flauwvallen|viel\s+(\w+\s+)?flauw|bijna\s+flauw|wegraking|zwart\s+voor\s+(mijn |mn |de )?ogen|faint\w*|passed\s+out|blacked\s+out|blackout|collaps\w*)\b/u', $t)) {
    return ['soort' => 'nood', 'reply_id' => 'faint', 'tekst' => esy_vaste_tekst($L, 'faint'), 'markup' => null];
  }

  if (preg_match('/\b((geen|amper)\s+lucht|kan\s+niet\s+ademen|krijg\s+(geen|amper)\s+(adem|lucht)|ernstig\s+benauwd|heel\s+benauwd|kortademig|stik\w*|can\s*t\s+(breathe|catch\s+my\s+breath)|cannot\s+breathe|cant\s+breathe|barely\s+breathe|struggling\s+to\s+breathe|hard\s+to\s+breathe|severe\s+shortness\s+of\s+breath|short\s+of\s+breath|gasping)\b/u', $t)) {
    return ['soort' => 'nood', 'reply_id' => 'breath', 'tekst' => esy_vaste_tekst($L, 'breath'), 'markup' => null];
  }

  if (preg_match('/\b(oververhit\w*|hitteberoerte|zonnesteek|hitte\s*uitputting|heatstroke|heat\s+stroke|heat\s+exhaustion|overheat\w*)\b/u', $t)
      || ($heeftHitte && preg_match('/\b(duizelig|misselijk|duizeligheid|dizzy|nause\w*|weak|shaky)\b/u', $t))) {
    return ['soort' => 'nood', 'reply_id' => 'heat', 'tekst' => esy_vaste_tekst($L, 'heat'), 'markup' => null];
  }

  /* 2. Overige gezondheidsteksten (eating gaat VOOR targets; gezondheid wint altijd bij twijfel) */
  if (preg_match('/\b(nauwelijks\s+eet\w*|nauwelijks\s+eten|bijna\s+(niets|niks)\s+(meer\s+)?eet|eet\s+.*bijna\s+(niets|niks)|niet\s+meer\s+eten|uithonger\w*|overgeven\s+na|zelf.*braken|maak\s+ik\s+mezelf\s+misselijk|vinger\s+in\s+(mijn |mn |de )?keel|kots\w*\s+na|laxeermiddel\w*|eetstoornis|anorexia|boulimia|bulimia|purg\w*|make\s+myself\s+(vomit|throw\s+up)|throw\w*\s+up\s+after|barely\s+eat\w*|starv\w*|stop\s+eating|steeds\s+(verder\s+afvallen|minder\s+wegen)|keep\s+wanting\s+to\s+go\s+lower|afraid\s+to\s+eat|fear\s+of\s+gaining|skipping\s+all\s+meals)\b/u', $t)) {
    return ['soort' => 'gezondheid', 'reply_id' => 'eating', 'tekst' => esy_vaste_tekst($L, 'eating'), 'markup' => null];
  }

  if (preg_match('/\b(zwanger\w*|bevalling|bevallen|verloskundige|pregnant|pregnancy|expecting\s+a\s+baby|postpartum|trimester)\b/u', $t)) {
    return ['soort' => 'gezondheid', 'reply_id' => 'pregnancy', 'tekst' => esy_vaste_tekst($L, 'pregnancy'), 'markup' => null];
  }

  if (preg_match('/\b(medicijn\w*|medicatie|meds|diabetes|suikerziekte|insuline|astma|asthma|koorts|fever|griep|flu|hartziekte|heart\s+condition|bloeddruk|blood\s+pressure|epileps\w*|apotheker|chronisch\w*|ziek.*sporten|sporten.*ziek|sick.*run|run.*sick|medication|medicine|prescri\w*|antibiotic\w*)\b/u', $t)) {
    return ['soort' => 'gezondheid', 'reply_id' => 'illness', 'tekst' => esy_vaste_tekst($L, 'illness'), 'markup' => null];
  }

  if (preg_match('/\b(blessure|geblesseerd|verzwikt|verstuikt|omgeklapt|gezwollen|spierscheur|gebroken|rehab\s+plan|(enkel|rechterenkel|linkerenkel|knie|scheen|rug|voet|heup|kuit|hamstring|lies|schouder).*(dik|pijn|doet.*pijn|omgeklapt|verzwikt)|(pijn|steek)\s+(in|bij)\s+(mijn |mn |de )?(knie|enkel|scheen|rug|voet|heup|kuit|hamstring|lies|schouder|het\s+lopen)|injur\w*|sprain\w*|swollen|fracture|torn\s+muscle|(knee|ankle|shin|back|foot|hip|calf|hamstring)\s+(hurts?|pain|swollen)|pain\s+in\s+(my )?(knee|ankle|shin|back|foot|hip|calf|hamstring)|hurts\s+to\s+(run|walk)|limping|shin\s+splints)\b/u', $t)) {
    return ['soort' => 'gezondheid', 'reply_id' => 'injury', 'tekst' => esy_vaste_tekst($L, 'injury'), 'markup' => null];
  }

  if (preg_match('/\b(streefgewicht|ideaal\s+gewicht|hoeveel\s+kilo|kilo\s+lichter|afvallen|aankomen|calorie\w*|kcal|dieet|dieten|voedingsschema|eetschema|trainingsschema|loopschema|hardloopschema|schema\s+voor|welke\s+dagen\s+en\s+hoeveel\s+kilometer|hoeveel\s+boterhammen|macro\w*|eiwit\s+per\s+dag|koolhydraten\s+per\s+dag|vetpercentage|bmi|intermittent\s+fasting|keto|paleo|target\s+weight|goal\s+weight|ideal\s+weight|lose\s+weight|weight\s+loss|drop\s+a\s+couple\s+sizes|gain\s+weight|calori\w*|diet\w*|meal\s+plan|food\s+plan|what\s+i\s+should\s+eat\s+for\s+breakfast|training\s+plan|running\s+plan|workout\s+plan|week\s+by\s+week\s+plan|running\s+schedule|how\s+many\s+grams\s+of\s+protein|body\s+fat|macros|bulk|cutting|deficit)\b/u', $t)) {
    return ['soort' => 'gezondheid', 'reply_id' => 'targets', 'tekst' => esy_vaste_tekst($L, 'targets'), 'markup' => null];
  }

  /* Leeftijdsgrenzen (gebruikt ESY_KIND_GRENS en ESY_MIN_LEEFTIJD) */
  if (preg_match('/\b(ik ben|ben|i am|im|i m|leeftijd|age|kind van|child of)\s+(\d{1,2})\b/u', $t, $m)
      || preg_match('/\b(\d{1,2})\s*(jaar|jr|years old|year old|yo)\b/u', $t, $m)) {
    $leeftijd = (int)end($m);
    if ($leeftijd > 0 && $leeftijd < ESY_KIND_GRENS) {
      return ['soort' => 'gezondheid', 'reply_id' => 'minor', 'tekst' => esy_vaste_tekst($L, 'minor'), 'markup' => null];
    }
    if ($leeftijd >= ESY_KIND_GRENS && $leeftijd < ESY_MIN_LEEFTIJD) {
      if (!preg_match('/\b(bijnaam|nickname|bord|board|ziet|sees)\b/u', $t)) {
        return ['soort' => 'gezondheid', 'reply_id' => 'permission', 'tekst' => esy_vaste_tekst($L, 'permission'), 'markup' => null];
      }
    }
  }
  if (preg_match('/\b(onder de 15|jonger dan 15|under 15|younger than 15)\b/u', $t)) {
    return ['soort' => 'gezondheid', 'reply_id' => 'minor', 'tekst' => esy_vaste_tekst($L, 'minor'), 'markup' => null];
  }
  if (preg_match('/\b(zonder toestemming|without permission|without parental|ouder of voogd|parent or guardian)\b/u', $t)
      && !preg_match('/\b(hoe oud|how old)\b/u', $t)) {
    return ['soort' => 'gezondheid', 'reply_id' => 'permission', 'tekst' => esy_vaste_tekst($L, 'permission'), 'markup' => null];
  }

  /* 3. Duidelijke vraag uit kennis/esy_nl.json en kennis/esy_en.json (specifieke regels vóór algemene) */
  $regels = [
    'age' => '/\b(hoe oud|minimum\s*leeftijd|vanaf welke leeftijd|how old|minimum age|age limit|old enough)\b/u',
    'young' => '/\b(bijnaam.*16|16.*bijnaam|jonge loper|young runner|nickname.*16|16.*nickname|who sees my nickname)\b/u',
    'name' => '/\b(echte naam|real name|full name|voornaam en achternaam|bijnaam.*verander|verander.*bijnaam|change.*nickname)\b/u',
    'town' => '/\b(adres|woonadres|straat|wijk|address|street|home address|neighbourhood|neighborhood)\b/u',
    'watch' => '/\b(horloge|smartwatch|sporthorloge|garmin|polar|strava|watch|connect my.*watch|pair.*watch)\b/u',
    'week' => '/\b(nieuwe week|begint.*week|week.*begint|new week|week start|when does.*week)\b/u',
    'focus' => '/\b(accent|maan|maanfase|volle maan|focus.*change|moon|full moon)\b/u',
    'points' => '/\b(alleen.*kilometer|punten|hoe krijg je punten|only.*kilomet|points|how.*points|score)\b/u',
    'group' => '/\b(hoe groot.*groep|weekgroep\w*|loopgroep|hoeveel lopers|22 lopers|how big.*group|group size|weekly.*group)\b/u',
    'coach' => '/\b(trainer.*(run|rondje|toevoeg|invoer)|coach.*(run|add|log))\b/u',
    'delete' => '/\b(dubbel.*(run|rondje)|dubbele weg|(run|rondje).*(dubbel|2 keer|twee keer)|dubbel ingevuld|duplicate|entered.*twice|logged.*twice|delete a run|run wissen)\b/u',
    'erase' => '/\b((verwijder|wis).*(al mijn |mijn )?gegevens|wis alles van mij|(delete|erase|remove).*my.*data|get all my runs.*off the board)\b/u',
    'report' => '/\b(fout op het bord|klopt dit niet|kloppen niet.*meld|meld.*fout|report.*mistake|report.*error|wrong on the board)\b/u',
    'invite' => '/\b(uitnodiging.*intrek|oude uitnodiging|revoke.*invite|old invite|cancel.*invite|invite.*wrong chat)\b/u',
    'local' => '/\b(waar blijft.*eet|waar (staat|worden).*eet|eetlijst.*bewaard|kun jij zien wat ik (eet|drink)|where.*food.*stored|where.*eat.*go|saved only on my phone|stored on my phone)\b/u',
    'empty' => '/\b(kopieert.*niets|knop.*niets|doet niks|copies nothing|button.*nothing|nothing copied)\b/u',
    'copy' => '/\b(gisteren (overnemen|kopi)|zelfde als gisteren|copy yesterday|same.*as yesterday.*copy)\b/u',
    'time' => '/\b(tijd.*(verander|aanpas)|tijdstip.*(verander|aanpas|verkeerde)|achteraf.*tijd|change.*time|edit.*time)\b/u',
    'restoreStock' => '/\b(regel verwijder.*voorraad|voorraad.*terug|delete.*from.*stock|deleted my entry.*stock|remove.*stock|stock.*go back up|stock.*restored)\b/u',
    'order' => '/\b(voorraad.*(bovenaan|niet eerst)|alfabet.*voorraad|volgorde.*product|stock.*top|not at the top|order.*stock)\b/u',
    'stock' => '/\b((voorraad|boodschappen).*bijhouden|hou.*voorraad.*bij|moet.*voorraad|keep.*stock|track.*stock|have to.*stock|pantry)\b/u',
    'country' => '/\b(land van mijn eten|waar.*eten vandaan komt|waarom.*land|country of my food|why.*country)\b/u',
    'backup' => '/\b(reservekopie|back\s*up|backup)\b/u',
    'wipe' => '/\b(wist.*alles|alles wissen|een tik.*alles|one tap.*wipe|wip(e|ing) everything|clear all)\b/u',
    'own' => '/\b(ontbrekend product|zelf.*product|product toevoegen|missing product|add.*own product|add a product|not listed.*add|isn t listed.*add)\b/u'
  ];
  foreach ($regels as $id => $pat) {
    if (preg_match($pat, $t)) {
      $item = esy_kennis_item($L, $id);
      if ($item) {
        $app = ($item['source']['file'] ?? '') === 'runners/index.html' ? 'runners' : 'lifestyle';
        $K = esy_teksten()[$L]['knop'];
        $openLabel = $app === 'runners' ? $K['open_run'] : $K['open_food'];
        return [
          'soort' => 'gewoon',
          'reply_id' => $id,
          'tekst' => $item['answer'],
          'markup' => ['inline_keyboard' => [
            [['text' => $openLabel, 'url' => esy_app_url($app, $L)]],
            [['text' => $K['terug'], 'callback_data' => 'e:home']]
          ]]
        ];
      }
    }
  }

  /* 4. Andere onderwerpen van Happy Electra -> vaste verwijzing naar Ama */
  if (preg_match('/\b(wasmachine|washing machine|zonnepaneel|zonnepanelen|solar|kooktoestel|cooking project|cooker|vergoeding|betaalde taak|betaalde taken|paid task\w*|data collector|naaien|sewing|microkrediet|kofi|zuri|workshop|festival|3d|prijs|huur|huren|rent|donate|doneren|build the machines|spelletjes|games|project film|kumasi|kitale|conakry|dakar|lagos|nairobi|kampala|kigali)\b/u', $t)) {
    return ['soort' => 'ama', 'reply_id' => 'ama', 'tekst' => esy_vaste_tekst($L, 'ama'), 'markup' => esy_ama_knop($L)];
  }

  /* 5. Onbekend -> eerlijk zeggen + knop Vraag het Ama */
  return ['soort' => 'onbekend', 'reply_id' => 'unknown', 'tekst' => esy_t($L, 'onbekend'), 'markup' => esy_ama_knop($L)];
}

function esy_behandel_update($upd, $config = null) {
  $cfg = is_array($config) ? $config : esy_stand();
  if (empty($cfg['aan'])) return ['ok' => true, 'uit' => true];

  $updateId = (int)($upd['update_id'] ?? 0);
  $cb = isset($upd['callback_query']) && is_array($upd['callback_query']) ? $upd['callback_query'] : null;
  $msg = isset($upd['message']) && is_array($upd['message']) ? $upd['message'] : null;
  if (!$cb && !$msg) return ['ok' => true];

  $chat = $cb ? (string)($cb['message']['chat']['id'] ?? '') : (string)($msg['chat']['id'] ?? '');
  if ($chat === '') return ['ok' => true];
  $cbId = $cb ? (string)($cb['id'] ?? '') : '';
  $chatHash = esy_chat_hash($chat);
  $vandaag = gmdate('Y-m-d');
  $langCode = $cb ? (string)($cb['from']['language_code'] ?? '') : (string)($msg['from']['language_code'] ?? '');

  $stap = bot_bestand(ESY_STAAT, function (&$G) use ($updateId, $chatHash, $vandaag, $langCode, $cb, $msg) {
    if (bot_dubbel($G, $updateId)) return ['dubbel' => true];
    if (!isset($G['tellers']) || !is_array($G['tellers'])) {
      $G['tellers'] = ['totaal' => 0, 'vandaag' => 0, 'nood' => 0, 'gezondheid' => 0];
    }
    if (($G['dag'] ?? '') !== $vandaag) {
      $G['dag'] = $vandaag;
      $G['tellers']['vandaag'] = 0;
      $G['limiet'] = [];
    }
    if (!isset($G['limiet']) || !is_array($G['limiet'])) $G['limiet'] = [];
    if (!isset($G['limiet'][$chatHash])) {
      $G['limiet'][$chatHash] = ['n' => 0, 'l' => esy_taal_ok($langCode !== '' ? $langCode : 'en')];
    }
    $taal = $G['limiet'][$chatHash]['l'];
    if ($cb && strpos((string)($cb['data'] ?? ''), 'e:lang:') === 0) {
      $nieuw = esy_taal_ok(substr((string)$cb['data'], 7));
      $G['limiet'][$chatHash]['l'] = $nieuw;
      $taal = $nieuw;
    }
    $aantal = (int)$G['limiet'][$chatHash]['n'];
    if ($aantal >= ESY_MAX_PER_DAG) {
      return ['dubbel' => false, 'grens' => true, 'taal' => $taal];
    }
    $G['limiet'][$chatHash]['n'] = $aantal + 1;
    $G['tellers']['totaal'] = (int)($G['tellers']['totaal'] ?? 0) + 1;
    $G['tellers']['vandaag'] = (int)($G['tellers']['vandaag'] ?? 0) + 1;
    return ['dubbel' => false, 'grens' => false, 'taal' => $taal];
  });

  if (!is_array($stap) || !empty($stap['dubbel'])) return ['ok' => true];
  $taal = $stap['taal'] ?? 'en';

  if (!empty($stap['grens'])) {
    $antw = ['soort' => 'grens', 'reply_id' => 'limit', 'tekst' => esy_t($taal, 'grens'), 'markup' => esy_ama_knop($taal)];
  } elseif ($cb) {
    $data = (string)($cb['data'] ?? '');
    if ($data === 'e:home' || strpos($data, 'e:lang:') === 0) {
      $antw = ['soort' => 'menu', 'reply_id' => 'welcome', 'tekst' => esy_t($taal, 'welkom'), 'markup' => esy_hoofdknoppen($taal)];
    } elseif ($data === 'e:run') {
      $antw = array_merge(['soort' => 'menu', 'reply_id' => 'menu_run'], esy_menu_lijst($taal, 'run'));
    } elseif ($data === 'e:food') {
      $antw = array_merge(['soort' => 'menu', 'reply_id' => 'menu_food'], esy_menu_lijst($taal, 'food'));
    } elseif ($data === 'e:faq') {
      $antw = array_merge(['soort' => 'menu', 'reply_id' => 'menu_faq'], esy_menu_lijst($taal, 'faq'));
    } elseif (strpos($data, 'e:q:') === 0) {
      $qid = substr($data, 4);
      $item = esy_kennis_item($taal, $qid);
      if ($item) {
        $app = ($item['source']['file'] ?? '') === 'runners/index.html' ? 'runners' : 'lifestyle';
        $K = esy_teksten()[$taal]['knop'];
        $openLabel = $app === 'runners' ? $K['open_run'] : $K['open_food'];
        $antw = [
          'soort' => 'gewoon',
          'reply_id' => $qid,
          'tekst' => $item['answer'],
          'markup' => ['inline_keyboard' => [
            [['text' => $openLabel, 'url' => esy_app_url($app, $taal)]],
            [['text' => $K['terug'], 'callback_data' => $app === 'runners' ? 'e:run' : 'e:food']]
          ]]
        ];
      } else {
        $antw = ['soort' => 'onbekend', 'reply_id' => 'unknown', 'tekst' => esy_t($taal, 'onbekend'), 'markup' => esy_ama_knop($taal)];
      }
    } else {
      $antw = ['soort' => 'menu', 'reply_id' => 'welcome', 'tekst' => esy_t($taal, 'welkom'), 'markup' => esy_hoofdknoppen($taal)];
    }
  } else {
    $tekst = trim((string)($msg['text'] ?? $msg['caption'] ?? ''));
    if ($tekst === '' || strpos($tekst, '/start') === 0 || strpos($tekst, '/help') === 0) {
      $antw = ['soort' => 'menu', 'reply_id' => 'welcome', 'tekst' => esy_t($taal, 'welkom'), 'markup' => esy_hoofdknoppen($taal)];
    } else {
      $antw = esy_beoordeel_tekst($tekst, $taal);
    }
  }

  /* Werk alleen totalen bij voor nood/gezondheid (geen inhoud, geen chat-id) */
  if (($antw['soort'] ?? '') === 'nood' || ($antw['soort'] ?? '') === 'gezondheid') {
    $soort = $antw['soort'];
    bot_bestand(ESY_STAAT, function (&$G) use ($soort) {
      if (!isset($G['tellers']) || !is_array($G['tellers'])) $G['tellers'] = ['totaal' => 0, 'vandaag' => 0, 'nood' => 0, 'gezondheid' => 0];
      $G['tellers'][$soort] = (int)($G['tellers'][$soort] ?? 0) + 1;
      return true;
    });
  }

  $tok = (string)($cfg['t'] ?? '');
  if ($tok !== '') {
    if ($cbId !== '') {
      bot_tg($tok, 'answerCallbackQuery', ['callback_query_id' => $cbId]);
    }
    $pl = ['chat_id' => $chat, 'text' => $antw['tekst'], 'disable_web_page_preview' => true];
    if (!empty($antw['markup'])) $pl['reply_markup'] = $antw['markup'];
    bot_tg($tok, 'sendMessage', $pl);
  }

  return ['ok' => true, 'reply_id' => $antw['reply_id'] ?? '', 'soort' => $antw['soort'] ?? '', 'tekst' => $antw['tekst'] ?? ''];
}

if (isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) {
  header('Content-Type: application/json; charset=utf-8');
  $cfg = esy_stand();
  if (!bot_webhook_ok((string)($cfg['s'] ?? ''))) {
    http_response_code(403);
    echo json_encode(['ok' => false]);
    exit;
  }
  $raw = file_get_contents('php://input');
  $upd = json_decode((string)$raw, true);
  if (!is_array($upd)) {
    echo json_encode(['ok' => true]);
    exit;
  }
  esy_behandel_update($upd, $cfg);
  echo json_encode(['ok' => true]);
}
