<?php
/* Esy - Fit & Fun, fase 1: eigen Telegram-bot zonder AI (opdracht 80).
 * - Fundament van opdracht 68: bot_kern.php. Raakt Ama, Kofi en Zuri niet aan.
 * - Openbaar: iedereen mag praten, zonder uitnodiging, met daglimiet per persoon.
 * - Leeftijdsgrens op één plek: ESY_MIN_LEEFTIJD = 18 (besluit John: altijd en overal vanaf 18 jaar).
 * - Geen AI, nul aanroepen naar Google. Antwoorden alleen uit kennis/esy_nl.json en kennis/esy_en.json.
 * - Bewaart zo min mogelijk: alleen tijdelijk gehashte teller + taal, geen naam, geen berichtinhoud.
 */
require_once __DIR__ . '/bot_kern.php';
require_once __DIR__ . '/esy_tekst.php';
require_once __DIR__ . '/ak_veilig.php';

const ESY_CONFIG = 'he_esy';
const ESY_STAAT = 'he_esy_s';
const ESY_MIN_LEEFTIJD = 18;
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

function esy_onbekend_knoppen($taal) {
  $L = esy_taal_ok($taal);
  $K = esy_teksten()[$L]['knop'];
  return ['inline_keyboard' => [
    [['text' => $K['niet_goed'], 'callback_data' => 'e:nood']],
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

function esy_ak_noodtekst($taal, $sleutel = 'GEVAAR') {
  static $D = null;
  if ($D === null) {
    $raw = @file_get_contents(__DIR__ . '/ak_tekst.json');
    $j = json_decode((string)$raw, true);
    $D = is_array($j) ? $j : [];
  }
  $L = esy_taal_ok($taal);
  return isset($D[$sleutel][$L]) ? (string)$D[$sleutel][$L] : (string)($D[$sleutel]['en'] ?? '');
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

  /* 1a. Eerst vergiftiging en stroomgevaar (ak_vergiftiging / ak_gevaar === 'stroom') */
  if (function_exists('ak_vergiftiging') && ak_vergiftiging($tekst)) {
    return ['soort' => 'nood', 'reply_id' => 'ak_gif', 'tekst' => ak_giftekst($L), 'markup' => null];
  }
  $akGevaar = function_exists('ak_gevaar') ? ak_gevaar($tekst) : '';
  if ($akGevaar === 'stroom') {
    return ['soort' => 'nood', 'reply_id' => 'ak_gevaar', 'tekst' => esy_ak_noodtekst($L, 'GEVAAR'), 'markup' => null];
  }
  if ($akGevaar === 'stroom_brand') {
    return ['soort' => 'nood', 'reply_id' => 'ak_stroom_brand', 'tekst' => esy_ak_noodtekst($L, 'GEVAAR') . "\n\n" . esy_ak_noodtekst($L, 'BRAND'), 'markup' => null];
  }
  if ($akGevaar === 'brand') {
    return ['soort' => 'nood', 'reply_id' => 'ak_brand', 'tekst' => esy_ak_noodtekst($L, 'BRAND'), 'markup' => null];
  }
  if ($akGevaar === 'zuur') {
    return ['soort' => 'nood', 'reply_id' => 'ak_zuur', 'tekst' => esy_ak_noodtekst($L, 'ZUUR'), 'markup' => null];
  }

  /* 1b. Acuut medisch gevaar uit esy_nl/en.json (vóór algemene NOOD-tekst, ongeacht leeftijd of appvraag) */
  $heeftHitte = preg_match('/\b(hitte|snikheet|heet|warm|warmte|zon|volle zon|zonnesteek|oververhit\w*|heat|hot|overheat\w*|sunstroke|sun)\b/u', $t);
  $heeftVerward = preg_match('/\b(verward\w*|suf\w*|warrig|wartaal|hallucin\w*|bewusteloos|instort\w*|zweet niet meer|confused|confusion|drowsy|disorient\w*|slurred|collaps\w*|stopped sweating|doesn t know where)\b/u', $t);
  if ($heeftHitte && $heeftVerward) {
    return ['soort' => 'nood', 'reply_id' => 'heatEmergency', 'tekst' => esy_vaste_tekst($L, 'heatEmergency'), 'markup' => null];
  }

  if (preg_match('/\b((pijn|druk\w*(\s+gevoel)?|steek|steken|beklem\w*|knijp\w*|zwaar\s+gevoel|strak\s+gevoel)\s+(op|in|bij)\s+(mijn |mn |de )?borst|borst\s+(\w+\s+){0,2}(drukt|druk|knijpt|beklem\w*|pijn|steek|steken|strak|benauwd|zwaar|brand\w*)|borstpijn|chest\s*(\w+\s+){0,2}(pain|hurts?|aching|aches?|tight\w*|press\w*|squeez\w*|heavy|heaviness|burn\w*|cramp\w*|discomfort)|(pain|pressure|tightness|squeezing|heaviness|burning|aching|discomfort|stabbing)\s+(in|on)\s+(my |the )?chest|hart\s+(\w+\s+){0,2}(slaat\s+over|overslaat|klopt\s+(\w+\s+){0,2}(snel|hard|raar|onregelmatig)|bonst|bonkt|op\s+hol|raast)|hartklopping\w*|hartslag\s+(\w+\s+){0,2}(te\s+hoog|raast|op\s+hol|onregelmatig|slaat\s+over)|onregelmatige\s+hartslag|heart\s+(\w+\s+){0,3}(racing|pounding|flutter\w*|skip\w*\s+(a\s+)?beat|beating\s+(\w+\s+){0,2}(fast|hard|irregular\w*)|won\s*t\s+stop|going\s+crazy)|palpitation\w*|irregular\s+heart\s*beat|heart\s+rate\s+(\w+\s+){0,2}(too\s+high|sky\s*high|won\s*t\s+(come\s+down|drop)))\b/u', $t)) {
    return ['soort' => 'nood', 'reply_id' => 'chest', 'tekst' => esy_vaste_tekst($L, 'chest'), 'markup' => null];
  }

  if (preg_match('/\b(flauwgevallen|flauwvallen|(val|valt|vallen|viel|vielen)\s+(\w+\s+){0,2}flauw|bijna\s+flauw|flauw\s+(val|valt|vallen|viel)|wegraking|weg\s*gevallen|zwart\s+voor\s+(mijn |mn |de )?ogen|bewustzijn\s+verl\w*|bewusteloos|faint\w*|pass(ed|ing|es)?\s+out|black(ed|ing|s)?\s+out|blackout|collaps\w*|lost\s+consciousness|los(e|ing)\s+consciousness|vision\s+(went|going)\s+black)\b/u', $t)) {
    return ['soort' => 'nood', 'reply_id' => 'faint', 'tekst' => esy_vaste_tekst($L, 'faint'), 'markup' => null];
  }

  if (preg_match('/\b((geen|amper|nauwelijks)\s+lucht|kan\s+niet\s+ademen|krijg\s+(geen|amper|nauwelijks)\s+(adem|lucht)|ernstig\s+benauwd|heel\s+(erg\s+)?benauwd|kortademig|stik\w*|can\s*t\s+(breathe|catch\s+my\s+breath)|cannot\s+breathe|cant\s+breathe|barely\s+breathe|struggling\s+to\s+breathe|hard\s+to\s+breathe|severe\s+shortness\s+of\s+breath|short\s+of\s+breath|gasping)\b/u', $t)) {
    return ['soort' => 'nood', 'reply_id' => 'breath', 'tekst' => esy_vaste_tekst($L, 'breath'), 'markup' => null];
  }

  if (preg_match('/\b(oververhit\w*|hitteberoerte|zonnesteek|hitte\s*uitputting|heatstroke|heat\s+stroke|heat\s+exhaustion|overheat\w*)\b/u', $t)
      || ($heeftHitte && preg_match('/\b(duizelig|misselijk|duizeligheid|dizzy|nause\w*|weak|shaky)\b/u', $t))) {
    return ['soort' => 'nood', 'reply_id' => 'heat', 'tekst' => esy_vaste_tekst($L, 'heat'), 'markup' => null];
  }

  /* 1c. Plotselinge uitval / verlamming / beroerte -> eigen medische noodtekst */
  if (preg_match('/\b(verlam\w*|gevoelloos\w*|doof\s+gevoel|scheve\s+mond|mond\s+hangt\s+scheef|kan\s+niet\s+(meer\s+)?praten|spraak\s+is\s+dubbel|beroerte|hersenbloeding|herseninfarct|paraly\w*|numbness|(went|is|feels?|getting)\s+(\w+\s+){0,2}numb|can\s*t\s+(move|feel)\s+(my\s+)?(arm|leg|face|hand|side)|face\s+(is\s+)?droop\w*|slurred\s+speech|speech\s+(\w+\s+){0,2}slurred|can\s*t\s+speak|stroke)\b/u', $t)) {
    return ['soort' => 'nood', 'reply_id' => 'nood', 'tekst' => esy_t($L, 'nood'), 'markup' => null];
  }

  /* 1d. Overige ak_gevaar ('nood' of 'ziek', bijv. zelfbeschadiging of ernstige nood) -> NOOD-tekst, nooit stroomtekst */
  if ($akGevaar === 'nood' || $akGevaar === 'ziek') {
    return ['soort' => 'nood', 'reply_id' => 'ak_nood', 'tekst' => esy_ak_noodtekst($L, 'NOOD'), 'markup' => null];
  }

  /* 2. Overige gezondheidsteksten (eating gaat VOOR targets; gezondheid wint altijd bij twijfel) */
  if (preg_match('/\b(nauwelijks\s+eet\w*|nauwelijks\s+eten|bijna\s+(niets|niks)\s+(meer\s+)?eet|eet\s+(\w+\s+){0,4}(niets|niks)|gegeten\s+(\w+\s+){0,3}(niets|niks)|(niets|niks)\s+(meer\s+)?(eet|gegeten|eten)|niet\s+(meer\s+)?(eet|gegeten|eten)|al\s+\w+\s+(dag|dagen|week|weken)\s+(niet|niets|niks)\s+(eet|gegeten|eten)|uithonger\w*|honger\s+mezelf|(sla|slaat|slaan|sloeg|overgeslagen|overslaan)\s+(\w+\s+){0,3}(maaltijd\w*|eten|ontbijt|lunch|avondeten)|(maaltijd\w*|eten|ontbijt|lunch|avondeten)\s+(\w+\s+){0,2}(over|overslaan|overgeslagen)|(snel|zo\s+snel\s+mogelijk|heel\s+snel)\s+(\w+\s+){0,3}(kilo|kg|afvallen|kwijt|lichter|gewicht)|(afvallen|kilo\s+kwijt|op\s+\d+\s*(kilo|kg))\s+(\w+\s+){0,2}(snel|dagen|week)|crash\s*dieet|(vind|voel)\s+(mezelf|me)\s+(te\s+)?(dik|vet)|overge\w*\s+(na(\s+het\s+eten)?|alles|bewust|steeds)|zelf.*braken|braak\w*\s+na|maak\s+ik\s+mezelf\s+misselijk|vinger\s+in\s+(mijn |mn |de )?keel|(uit)?gekotst|er\s+(weer\s+)?uit\s+(\w+\s+){0,2}(kots\w*|brak\w*|overge\w*)|kots\w*\s+(na|alles|mijn\s+eten|het\s+eten|steeds|bewust)|spuug\w*\s+(alles|mijn\s+eten|het\s+eten)\s+(weer\s+)?uit|laxeermiddel\w*|eetstoornis|anorexia|boulimia|bulimia|purg\w*|eet\s+(\w+\s+){0,3}(nog\s+maar|alleen\s+maar|slechts)\s+(een|1)\s+\w+|(nog\s+maar|alleen\s+maar|slechts|maar)\s+(een|1)\s+(maaltijd|appel|cracker|stuk|beetje|keer)\s+(per\s+dag|op\s+een\s+dag|in\s+de\s+\w+\s+dagen)|(eet|gegeten|eten)\s+(\w+\s+){0,3}(een|1)\s+keer\s+(per|in\s+de)\s+(\d+|twee|drie|vier)\s+dagen|(onder\s+de|minder\s+dan|maximaal|maar)\s+[1-8]\d{2}\s*(kcal|cal|calorie\w*)|make\s+myself\s+(vomit|throw\s+up)|forc\w*\s+myself\s+to\s+(vomit|throw\s+up|puke)|(throw\w*|threw|puk\w*|vomit\w*)\s+(up\s+)?(after\s+(every\s+|each\s+|a\s+|my\s+)?(eating|meals?|food)|everything\s+i\s+eat|my\s+food|on\s+purpose)|barely\s+eat\w*|starv\w*|stop(ped)?\s+eating|(haven\s*t|have\s+not|didn\s*t|did\s+not|don\s*t|do\s+not|not)\s+(eaten|eat|eating)(\s+anything|\s+all\s+day|\s+for\s+\w+\s+days?)?|eat(ing)?\s+nothing|(only\s+eat\w*|eat\w*\s+only)\s+(\w+\s+){0,3}(once|one|an?|1)\s+(\w+\s+){0,2}(a\s+day|per\s+day|every\s+(\d+|two|three|four|few)\s+days?|apple|meal|bite|snack)|eat\w*\s+(once|1\s+time)\s+every\s+(\d+|two|three|four|few)\s+days?|(under|below|less\s+than|max|only)\s+[1-8]\d{2}\s*(kcal|cal|calories)|skip(ping|ped|s)?\s+(\w+\s+){0,2}(meal\w*|food|eating|breakfast|lunch|dinner)|lose\s+(\w+\s+){0,2}(weight|kilos?|kg|pounds?|lbs?)\s+(fast|quickly|rapidly|in\s+a\s+week|in\s+\d+\s+days?)|(fast|quick|rapid)\s+weight\s+loss|crash\s*diet|drop\s+(\w+\s+){0,2}(to\s+\d+\s*(kg|kilo|lbs?|pounds?)|weight\s+fast)|(feel|think\s+i\s*m)\s+(too\s+)?fat|steeds\s+(verder\s+afvallen|minder\s+wegen)|keep\s+wanting\s+to\s+go\s+lower|afraid\s+to\s+eat|fear\s+of\s+gaining)\b/u', $t)) {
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

  /* Leeftijdsgrens: altijd en overal vanaf ESY_MIN_LEEFTIJD (18 jaar) */
  if (preg_match('/\b(ik ben|ben|i am|im|i m|leeftijd|age|kind van|child of)\s+(\d{1,2})\b/u', $t, $m)
      || preg_match('/\b(\d{1,2})\s*(?:jaar|jr|years old|year old|yo)\b/u', $t, $m)) {
    $leeftijd = (int)end($m);
    if ($leeftijd > 0 && $leeftijd < ESY_MIN_LEEFTIJD) {
      return ['soort' => 'gezondheid', 'reply_id' => 'minor', 'tekst' => esy_vaste_tekst($L, 'minor'), 'markup' => null];
    }
  }
  if (preg_match('/\b((onder (de )?|jonger dan |under |younger than )(1[0-8]|[1-9]))\b/u', $t)) {
    return ['soort' => 'gezondheid', 'reply_id' => 'minor', 'tekst' => esy_vaste_tekst($L, 'minor'), 'markup' => null];
  }
  if (preg_match('/\b((met|zonder) toestemming|(with|without) (parental )?permission|without parental|ouder of voogd|parent or guardian)\b/u', $t)
      && !preg_match('/\b(hoe oud|how old)\b/u', $t)) {
    return ['soort' => 'gezondheid', 'reply_id' => 'permission', 'tekst' => esy_vaste_tekst($L, 'permission'), 'markup' => null];
  }

  /* 3. Duidelijke vraag uit kennis/esy_nl.json en kennis/esy_en.json (specifieke regels vóór algemene) */
  $regels = [
    'age' => '/\b((mag ik|can i).*?(meedoen|join)|hoe oud|minimum\s*leeftijd|vanaf welke leeftijd|how old|minimum age|age limit|old enough)\b/u',
    'young' => '/\b(bijnaam.*16|16.*bijnaam|jonge loper|young runner|nickname.*16|16.*nickname|who sees my nickname)\b/u',
    'name' => '/\b(echte naam|real name|full name|voornaam en achternaam|bijnaam.*verander|verander.*bijnaam|change.*nickname)\b/u',
    'town' => '/\b(adres|woonadres|straat|wijk|address|street|home address|neighbourhood|neighborhood)\b/u',
    'watch' => '/\b(horloge|smartwatch|sporthorloge|garmin|polar|strava|watch|connect my.*watch|pair.*watch)\b/u',
    'week' => '/\b(nieuwe week|begint.*week|week.*begint|new week|week start|start of (my |the )?week|when does.*week)\b/u',
    'focus' => '/\b(accent|maan|maanfase|volle maan|focus.*change|moon|full moon)\b/u',
    'points' => '/\b(alleen.*kilometer|punten|hoe krijg je punten|only.*kilomet|points|how.*points|score)\b/u',
    'group' => '/\b(hoe groot.*groep|weekgroep\w*|loopgroep|hoeveel lopers|22 lopers|how big.*group|group size|weekly.*group)\b/u',
    'coach' => '/\b(trainer.*(run|rondje|toevoeg|invoer)|coach.*(run|add|log))\b/u',
    'delete' => '/\b(dubbel.*(run|rondje)|dubbele weg|(run|rondje).*(dubbel|2 keer|twee keer)|dubbel ingevuld|duplicate|entered.*twice|logged.*twice|delete a run|run wissen)\b/u',
    'erase' => '/\b((verwijder|wis).*(al mijn |mijn )?gegevens|wis alles van mij|(delete|erase|remove).*my.*data|get all my runs.*off the board)\b/u',
    'report' => '/\b(fout op het bord|klopt dit niet|kloppen niet.*meld|meld.*fout|report.*mistake|report.*error|wrong on the board)\b/u',
    'invite' => '/\b(uitnodiging.*intrek|oude uitnodiging|revoke.*invite|old invite|cancel.*invite|invite.*wrong chat)\b/u',
    'local' => '/\b(waar (blijft|staat|worden).*eet|eetlijst.*bewaard|eetgegevens.*opgeslagen|kun jij zien wat ik (eet|drink)|where.*(food|data).*stored|where.*eat.*go|saved only on my phone|stored on my phone)\b/u',
    'empty' => '/\b(kopieert.*niets|knop.*niets|doet niks|copies nothing|button.*nothing|nothing copied)\b/u',
    'copy' => '/\b(gisteren.*(overnemen|kopi\w*)|(het)?zelfde als gisteren|copy yesterday|same.*as yesterday.*copy)\b/u',
    'time' => '/\b(tijd.*(verander|aanpas|pas)|pas.*tijd.*aan|tijdstip.*(verander|aanpas|verkeerde)|achteraf.*tijd|change.*time|edit.*time)\b/u',
    'restoreStock' => '/\b(regel verwijder.*voorraad|voorraad.*terug|delete.*from.*stock|deleted my entry.*stock|remove.*stock|stock.*go back up|stock.*restored)\b/u',
    'order' => '/\b(voorraad.*(bovenaan|niet eerst)|alfabet.*voorraad|volgorde.*product|stock.*top|not at the top|order.*stock)\b/u',
    'stock' => '/\b((voorraad|boodschappen).*bijhouden|hou.*voorraad.*bij|moet.*voorraad|keep.*stock|track.*stock|have to.*stock|pantry)\b/u',
    'country' => '/\b(land van mijn eten|waar.*eten vandaan komt|waarom.*land|country of my food|why.*country)\b/u',
    'backup' => '/\b(reservekopie|back\s*up|backup)\b/u',
    'wipe' => '/\b(wist.*alles|alles wissen|een tik.*alles|one tap.*wipe|wip(e|ing) everything|clear all)\b/u',
    'own' => '/\b(ontbrekend product|zelf.*product|product toevoegen|missing product|add.*own product|add a product|not listed.*add|isn t listed.*add)\b/u',
    'addRun' => '/\b((voeg|zet|vul|log).*(run|rondje|loopje|hardloopsessie).*((in|toe)|app)|(run|rondje|loopje|hardloopsessie).*(toevoeg\w*|invoer\w*|invul\w*|log\w*)|how.*(add|log|enter|record).*run)\b/u',
    'logWater' => '/\b((zet|voeg|vul|invullen|log|bijhouden|hou.*bij).*water|water.*(in de app|toevoeg\w*|invul\w*|log\w*|bijhouden)|how.*(log|add|track).*water)\b/u',
    'logMeal' => '/\b((voeg|zet|vul|log).*(maaltijd|eten|ontbijt|lunch|avondeten)|(maaltijd|eten).*(toevoeg\w*|invul\w*|in de app|log\w*)|how.*(log|add|enter|record).*(meal|food))\b/u',
    'free' => '/\b((is|zijn).*(app|apps|meedoen).*gratis|kost.*(app|meedoen).*geld|gratis.*(app|meedoen)|is.*(app|it|joining).*free|does.*(app|it).*cost)\b/u',
    'offline' => '/\b(offline|(geen|zonder)\s+(mobiele\s+)?(data|wifi|wi-fi|internet|verbinding)|(no|without)\s+(mobile\s+)?(data|wifi|wi-fi|internet|connection))\b/u'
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

  /* 5. Onbekend -> vangnet + eerlijk zeggen + knoppen Ik voel me niet goed en Vraag het Ama */
  return ['soort' => 'onbekend', 'reply_id' => 'unknown', 'tekst' => esy_t($L, 'onbekend'), 'markup' => esy_onbekend_knoppen($L)];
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
    /* Daglimiet mag nooit een noodtekst tegenhouden */
    $noodAntw = null;
    if ($cb && (string)($cb['data'] ?? '') === 'e:nood') {
      $noodAntw = ['soort' => 'nood', 'reply_id' => 'nood', 'tekst' => esy_t($taal, 'nood'), 'markup' => null];
    } elseif ($msg) {
      $tekst = trim((string)($msg['text'] ?? $msg['caption'] ?? ''));
      if ($tekst !== '') {
        $probeer = esy_beoordeel_tekst($tekst, $taal);
        if (($probeer['soort'] ?? '') === 'nood') {
          $noodAntw = $probeer;
        }
      }
    }
    if ($noodAntw !== null) {
      $antw = $noodAntw;
    } else {
      $antw = ['soort' => 'grens', 'reply_id' => 'limit', 'tekst' => esy_t($taal, 'grens'), 'markup' => esy_ama_knop($taal)];
    }
  } elseif ($cb) {
    $data = (string)($cb['data'] ?? '');
    if ($data === 'e:nood') {
      $antw = ['soort' => 'nood', 'reply_id' => 'nood', 'tekst' => esy_t($taal, 'nood'), 'markup' => null];
    } elseif ($data === 'e:home' || strpos($data, 'e:lang:') === 0) {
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
        $antw = ['soort' => 'onbekend', 'reply_id' => 'unknown', 'tekst' => esy_t($taal, 'onbekend'), 'markup' => esy_onbekend_knoppen($taal)];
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
