<?php
/**
 * Zuinige modus voor Ama en Kofi (opdrachten 122 en 127):
 * 1. 30 vaste antwoorden zonder AI (strikt op hele vraag, geen aarde/schokken, geen interne regels, geen Nederlands in andere talen, geen beloftes, geen 'ontwerp').
 * 2. Alleen passende stukken kennis (kernfeiten + kort stedenblok + hooguit 8 best passende stukken met IDF-weging zonder stopwoorden en nooit midden in een stuk knippen).
 */

function ak_is_zuinig() {
  if (isset($GLOBALS['AK_PROEF']['zuinig'])) return (bool)$GLOBALS['AK_PROEF']['zuinig'];
  return !empty(ak_stand()['zuinig']);
}

/* Haalt alleen de getallen op uit rekenhart.js en steden.js (nooit interne regels of Nederlandse zinnen). */
function ak_zuinig_bedragen() {
  static $cache = null;
  if ($cache !== null) return $cache;
  $rh = ak_kennis_rekenhart();
  $sd = bot_steden();
  $kumasi = $sd['steden']['kumasi'] ?? [];
  $koers = !empty($kumasi['koers']) ? (float)$kumasi['koers'] : (float)($rh['koers'] ?? 13.0);
  $munt = !empty($kumasi['munt']) ? $kumasi['munt'] : 'GH₵';

  $wasBasis = (float)($rh['wassen']['huur']['basis'] ?? 9);
  $wasGhs = ak_kennis_munt_bedrag($wasBasis, 'kumasi', $munt);
  $wasEur = ak_kennis_rond_eur($koers > 0 ? $wasBasis / $koers : 0.7);

  $akLaag = (float)($rh['koken']['huur_alleskoker']['laag'] ?? 9) * 12 / 52;
  $akHoog = (float)($rh['koken']['huur_alleskoker']['hoog'] ?? 15) * 12 / 52;
  $akGhs = ak_kennis_munt_bedrag($akLaag, 'kumasi', $munt) . ' – ' . ak_kennis_munt_bedrag($akHoog, 'kumasi', $munt);
  $akEur = ak_kennis_rond_eur($koers > 0 ? $akLaag / $koers : 0.69) . ' – ' . ak_kennis_rond_eur($koers > 0 ? $akHoog / $koers : 1.15);

  return $cache = [
    'was_ghs' => $wasGhs,
    'was_eur' => $wasEur,
    'ak_ghs'  => $akGhs,
    'ak_eur'  => $akEur,
  ];
}

/* Stopwoorden in 5 talen die niet mogen meetellen bij het kiezen van kennisstukken. */
function ak_zuinig_stopwoorden() {
  static $stop = null;
  if ($stop !== null) return $stop;
  $lijst = [
    // NL
    'de','het','een','en','of','is','zijn','was','ben','ik','je','jij','we','wij','u','ze','zij','hij','dit','dat','die','wat','hoe','wie','waar','op','in','te','van','voor','met','aan','bij','uit','om','er','al','ook','nog','niet','geen','kan','kun','mag','moet','wil','heeft','heb','hebben','als','dan','maar','wel','naar','over','tot','per','wordt','worden','doen','doet','gaat','gaan','mijn','jouw','ons','onze','hun','alles',
    // EN
    'the','a','an','and','or','is','are','was','were','be','am','i','you','we','they','he','she','it','this','that','these','those','what','how','who','where','on','in','to','of','for','with','at','by','from','about','as','if','then','but','not','no','can','could','may','must','will','would','do','does','did','have','has','had','my','your','our','their','per','get','make','use','all',
    // FR
    'le','la','les','un','une','des','du','de','et','ou','est','sont','je','tu','il','elle','nous','vous','ils','ce','cet','cette','ces','que','qui','quoi','comment','ou','sur','dans','pour','avec','par','en','au','aux','ne','pas','plus','peut','puis','faut','fait','faire','mon','ma','mes','ton','ta','tes','son','sa','ses','notre','nos',
    // ES
    'el','la','los','las','un','una','unos','unas','de','del','y','o','es','son','yo','tu','el','ella','nosotros','ellos','esto','eso','que','como','quien','donde','en','por','para','con','sin','sobre','no','si','puede','puedo','hacer','hago','mi','mis','tu','tus','su','sus',
    // SW
    'na','ni','ya','wa','la','za','cha','vya','kwa','katika','au','je','kama','lakini','tu','pia','bila','sana','hii','hiyo','hizi','hizo','nini','vipi','nani','wapi','mimi','wewe','sisi','wao','yeye','ana','wana','ina','zina','kuwa','kuna','hakuna'
  ];
  return $stop = array_fill_keys($lijst, true);
}

/* 5-talige synoniemen zodat zoeken in NL-kennis ook werkt voor EN/FR/ES/SW vragen en vervolgvragen. */
function ak_zuinig_synoniemen() {
  return [
    'binnenplaats' => ['binnenplaats','erf','compound','courtyard','cour','patio','kiwanja','ideale','ideal','geschikt','suitable'],
    'wasmachine'   => ['wasmachine','wassen','teil','wasvrouw','washing','wash','tub','washerwoman','laver','bassine','lavadora','lavar','barreno','kufua','beseni','mashine'],
    'stomen'       => ['stomen','stoom','stoommandje','steam','steaming','steamer','vapeur','vapor','mvuke'],
    'soep'         => ['soep','saus','stoofpot','stoof','soup','stew','sauce','soupe','ragout','sopa','guiso','supu','mchuzi'],
    'rijst'        => ['rijst','rice','riz','arroz','wali','mchele'],
    'bonen'        => ['bonen','beans','haricots','frijoles','maharage','maharagwe'],
    'pap'          => ['pap','porridge','bouillie','gachas','uji'],
    'bakken'       => ['bakken','bak','olie','fry','frying','oil','frire','huile','freir','aceite','kukaanga','mafuta'],
    'banku'        => ['banku','fufu','ugali'],
    'deksel'       => ['deksel','openen','lid','open','couvercle','ouvrir','tapa','abrir','mfuniko','kufungua'],
    'lepel'        => ['lepel','houten','spoon','wooden','cuillere','bois','cuchara','madera','kijiko','mti'],
    'recepten'     => ['recept','recepten','recipe','recipes','recette','recettes','receta','recetas','mapishi'],
    'houtskool'    => ['houtskool','gas','charcoal','charbon','carbon','mkaa','gesi'],
    'smaak'        => ['smaak','smaakt','proef','taste','tastes','gout','sabor','ladha'],
    'schoon'       => ['schoon','schoonmaken','afwassen','clean','cleaning','nettoyer','limpiar','limpio','limpia','kusafisha','safisha','ninasafishaje','unasafishaje'],
    'pan'          => ['binnenpan','stalen','staal','zwarte','laag','steel','inner','coating','acier','acero','chuma','sufuria'],
    'hoeveel_eten' => ['hoeveel','past','liter','porties','food','fits','litres','combien','cuanto','kiasi','chakula'],
    'draaiknop'    => ['draaiknop','knop','stand','dial','knob','setting','bouton','perilla','kitufe'],
    'koken'        => ['koken','kook','gekookt','cook','cooking','cuire','cuisiner','cocinar','kupika','pika'],
    'koker'        => ['koker','alleskoker','rijstkoker','cooker','cuiseur','arrocera','jiko'],
    'premium'      => ['premium','start','verschil','difference','diferencia','tofauti'],
    'beschermer'   => ['beschermer','protector','protecteur','kinga'],
    'huur'         => ['huur','huren','kost','kosten','prijs','maand','week','tarief','rent','cost','price','month','louer','prix','alquilar','precio','kodi','bei','kukodisha'],
    'paygo'        => ['paygo','pay','betaal','betalen','borg','aanbetaling','lenen','schuld','deposit','loan','debt','acompte','caution','fianza','amana','mkopo'],
    'naaien'       => ['naai','naaien','naaimachine','kleermaker','strijkijzer','hub','sewing','tailor','iron','coudre','couture','tailleur','fer','coser','sastre','plancha','kushona','fundi','pasi'],
    'stroom'       => ['stroom','accu','batterij','zonnepaneel','aarde','zekering','aardlek','stopcontact','stekker','kabel','power','battery','solar','earth','ground','fuse','socket','plug','wire','courant','batterie','solaire','terre','prise','corriente','bateria','umeme','betri','sola','plagi'],
    'werk'         => ['taak','taken','vergoeding','verdienen','data','collector','bouwer','bouwen','gereedschap','uitbetaald','task','fee','earn','builder','build','tool','paid','tache','indemnite','construire','outil','tarea','pago','construir','kazi','malipo','kujenga'],
    'pers'         => ['pers','natte','kleding','wringen','press','wet','clothes','presse','linge','prensa','ropa','kukamua','nguo'],
    'organisatie'  => ['organisatie','school','fonds','donateur','gift','samenwerken','partner','organisation','fund','donor','donate','ecole','don','escuela','fondo','shirika','shule','mfuko'],
    'privacy'      => ['privacy','anoniem','code','internet','offline','telefoon','anonymous','phone','anonyme','telephone','anonimo','telefono','faragha','simu'],
    'stoppen'      => ['stoppen','opzeggen','proberen','kapot','reparatie','onderhoud','stop','cancel','broken','repair','maintenance','arreter','panne','entretien','parar','reparacion','kuacha','ukarabati','matengenezo'],
    'wanneer'      => ['wanneer','datum','starten','beginnen','stad','steden','when','date','start','city','cities','quand','ville','cuando','ciudad','lini','mji','miji'],
    'leeftijd'     => ['leeftijd','jaar','oud','kind','kinderen','age','old','child','children','enfant','edad','nino','umri','mtoto','watoto']
  ];
}

function ak_zuinig_concepten($tekst) {
  $p = ak_plat($tekst);
  $woorden = preg_split('/\s+/u', trim($p), -1, PREG_SPLIT_NO_EMPTY);
  $stop = ak_zuinig_stopwoorden();
  $syn = ak_zuinig_synoniemen();
  $concepten = [];
  foreach ($woorden as $w) {
    if (strlen($w) < 3 || isset($stop[$w])) continue;
    $gevonden = false;
    foreach ($syn as $kern => $lijst) {
      foreach ($lijst as $term) {
        if ($w === $term || (strlen($term) >= 4 && strpos($w, $term) === 0)) {
          $termen = [$kern => true];
          foreach ($lijst as $t2) {
            if (!isset($stop[$t2])) $termen[$t2] = true;
          }
          $concepten[$kern] = array_keys($termen);
          $gevonden = true;
          break;
        }
      }
    }
    if (!$gevonden) {
      $concepten['w:' . $w] = [$w];
    }
  }
  return $concepten;
}

function ak_zuinig_tokens($tekst) {
  $set = [];
  foreach (ak_zuinig_concepten($tekst) as $termen) {
    foreach ($termen as $t) $set[$t] = true;
  }
  return array_keys($set);
}

/* Kort stedenblok: alleen de stad uit vraag/gesprek, anders korte samenvatting (~1.500 tekens i.p.v. 13.000). */
function ak_kennis_steden_zuinig($zoekTekst, $metTaken = true) {
  $rh = ak_kennis_rekenhart();
  $sd = bot_steden();
  $steden = $sd['steden'] ?? [];
  $kumasi = $steden['kumasi'] ?? null;
  $koers = ($kumasi && !empty($kumasi['koers'])) ? (float)$kumasi['koers'] : (float)($rh['koers'] ?? 13.0);
  $munt = ($kumasi && !empty($kumasi['munt'])) ? $kumasi['munt'] : 'GH₵';

  $regels = [];
  $regels[] = 'PRIJZEN EN SCHATTINGEN (rechtstreeks uit rekenhart.js)';
  $regels[] = 'Alle bedragen zijn schattingen. Wij verhuren alleen. Wij verkopen niets.';
  $regels[] = ak_washuur();

  $ak = $rh['koken']['huur_alleskoker'] ?? null;
  if (is_array($ak) && !empty($ak['basis']) && $koers > 0) {
    $regels[] = 'Alles-Koker huren (schatting, verschilt per stad; cedi geldt alleen in Ghana): ' . ak_kennis_munt_bedrag($ak['basis'], 'kumasi', $munt)
      . ' per maand (laag ' . ak_kennis_munt_bedrag($ak['laag'], 'kumasi', $munt) . ', hoog ' . ak_kennis_munt_bedrag($ak['hoog'], 'kumasi', $munt)
      . '; ongeveer ' . ak_kennis_rond_eur((float)$ak['basis'] / $koers) . ' per maand).';
  }
  $ps = $rh['pers']['bijdrage_week'] ?? null;
  if (is_array($ps) && !empty($ps['basis'])) {
    $regels[] = 'Natte Kleding Pers (schatting, verschilt per stad; cedi geldt alleen in Ghana): ' . ak_kennis_munt_bedrag($ps['basis'], 'kumasi', $munt) . ' per week.';
  }
  $na = $rh['naaien']['bijdrage_week_eur'] ?? null;
  if (is_array($na) && !empty($na['basis'])) {
    $regels[] = 'Naaien op zonnestroom (Solar Sewing Hub, ' . (int)($rh['naaien']['plekken'] ?? 4) . ' plekken): schatting ' . ak_kennis_rond_eur($na['basis']) . ' per week.';
  }

  $plat = ' ' . ak_plat($zoekTekst) . ' ';
  $landMap = [
    'kumasi' => ['kumasi','ghana'],
    'kitale' => ['kitale','kenia','kenya'],
    'conakry' => ['conakry','guinee','guinea'],
    'dakar' => ['dakar','senegal'],
    'lagos' => ['lagos','nigeria'],
    'nairobi' => ['nairobi','kenia','kenya'],
    'kampala' => ['kampala','oeganda','uganda'],
    'kigali' => ['kigali','rwanda']
  ];
  $gevonden = [];
  foreach ($steden as $key => $s) {
    $termen = $landMap[$key] ?? [$key];
    foreach ($termen as $term) {
      if (strpos($plat, ' ' . $term) !== false) { $gevonden[$key] = $s; break; }
    }
  }

  $regels[] = '';
  if (count($gevonden) > 0) {
    $regels[] = 'STAD IN DEZE VRAAG (rechtstreeks uit steden.js)';
    $namen = ak_kennis_taak_namen();
    $vasteCodes = ['DC-T0','DC-T0b','DC-T1a','DC-T1b','DC-T1c','DC-T1d','DC-T2b','DC-T5d','DC-T2','DC-T3','DC-T4','DC-T5a','DC-T5b','DC-T5c','DC-T6','DC-T7'];
    foreach ($gevonden as $key => $s) {
      $stroomTxt = $s['stroom'] > 0 ? ($s['munt'] . ' ' . ak_kennis_nl_getal($s['stroom'], 3) . ' per kWh') : 'onbekend';
      $regels[] = 'Stad: ' . $s['naam'] . ($s['land'] !== '' ? ' (' . $s['land'] . ')' : '')
        . '. Munt: ' . $s['munt'] . '. Betalen: ' . $s['geld'] . '. Stroomprijs (schatting): ' . $stroomTxt . '.';
      $regels[] = 'Link: https://happyelectra.africa/#data-collector/' . $key;
      if ($metTaken) {
        $regels[] = 'Reis naar de markt (1x per dag): ' . $s['munt'] . ' ' . bot_marktreis($s);
        $codes = $vasteCodes;
        if (!empty($sd['taal'][$key])) {
          foreach (array_keys($sd['taal'][$key]) as $lc) $codes[] = $lc;
        }
        foreach ($codes as $code) {
          $info = bot_taak_info($key, $code);
          if (!$info) continue;
          $naam = $namen[$code] ?? $code;
          $bedragNl = number_format($info['bedrag'], 0, ',', '.');
          $regels[] = 'Taak ' . $s['naam'] . ': ' . $naam . ' | ' . $s['munt'] . ' ' . $bedragNl . ' (' . $info['minuten_tekst'] . ' min)';
        }
      }
    }
  } else {
    $regels[] = '8 STEDEN (samenvatting uit steden.js; taakbedragen verschillen per stad)';
    foreach ($steden as $key => $s) {
      $regels[] = '- ' . $s['naam'] . ' (' . $s['land'] . '): munt ' . $s['munt'] . ', betalen via ' . $s['geld'] . ', bord https://happyelectra.africa/#data-collector/' . $key;
    }
  }

  return implode("\n", $regels);
}

/* Bouwt een zuinige kennis-string: altijd kernfeiten + kort stedenblok + hooguit 8 best passende stukken (zonder midden in een stuk te knippen). */
function ak_kennis_zuinig($doelLabel, $vraag, $hist = [], $hulp = false, $opt = []) {
  $map = dirname(__DIR__) . '/kennis';
  $web = (string)@file_get_contents($opt['nl'] ?? ($map . '/nl.txt'));
  $ko = json_decode((string)@file_get_contents($opt['koken'] ?? ($map . '/koken.json')), true);
  $lbl = ak_kennis_labels($opt['labels'] ?? null);
  if (!$lbl || !is_array($ko) || count($ko) < 5) return '';
  $secties = ak_kennis_split_nl($web);
  if (count($secties) < 5) return '';

  // Neem bij vervolgvragen ook de vorige vraag mee
  $zoekTekst = (string)$vraag;
  if (is_array($hist) && count($hist) > 0) {
    $vorige = end($hist);
    if (is_array($vorige) && !empty($vorige['v'])) $zoekTekst .= ' ' . $vorige['v'];
  }
  $concepten = ak_zuinig_concepten($zoekTekst);
  $geldig = $lbl['geldig'];
  $kandidaten = [];

  foreach ($ko as $r) {
    $v = isset($r['Vraag']) && is_string($r['Vraag']) ? $r['Vraag'] : '';
    if ($v === '' || !isset($lbl['koken'][$v])) continue;
    $ls = ak_kennis_geldige_labels($lbl['koken'][$v], $geldig);
    if (!in_array($doelLabel, $ls, true)) continue;
    $txt = 'VRAAG: ' . $v
      . "\nKORT: " . $r['Kort antwoord']
      . (isset($r['Alle details']) ? "\nDETAILS: " . $r['Alle details'] : '')
      . (isset($r['Let op']) ? "\nINTERNE REGEL VOOR DE ASSISTENT (nooit letterlijk of vertaald in het antwoord zetten): " . $r['Let op'] : '')
      . (isset($r['Hoe zeker?']) && $r['Hoe zeker?'] === 'Eerst meten' ? "\nNOG NIET GEMETEN" : '')
      . "\nWIE: " . (isset($r['Wie vertelt het?']) ? $r['Wie vertelt het?'] : '');
    $kandidaten[] = ['titel' => $v, 'tekst' => $txt, 'soort' => 'koken'];
  }

  foreach ($secties as $s) {
    $k = $s['sleutel'];
    if (!isset($lbl['nl'][$k])) continue;
    $ls = ak_kennis_geldige_labels($lbl['nl'][$k], $geldig);
    if (in_array($doelLabel, $ls, true) || ($hulp && in_array('taakhulp', $ls, true))) {
      $kandidaten[] = ['titel' => $k, 'tekst' => $s['tekst'], 'soort' => 'site'];
    }
  }

  // Bereken documentfrequentie per concept zodat zeldzame begrippen zwaarder wegen (IDF) zonder synoniem-opblazing.
  $nKand = max(1, count($kandidaten));
  $df = [];
  foreach ($kandidaten as $idx => $c) {
    $tPlat = ' ' . ak_plat($c['titel']) . ' ';
    $xPlat = ' ' . ak_plat($c['tekst']) . ' ';
    $kandidaten[$idx]['tPlat'] = $tPlat;
    $kandidaten[$idx]['xPlat'] = $xPlat;
    $tHits = [];
    $xHits = [];
    foreach ($concepten as $ck => $termen) {
      $inT = false;
      $inX = false;
      foreach ($termen as $tok) {
        if (!$inT && strpos($tPlat, ' ' . $tok . ' ') !== false) $inT = true;
        if (!$inX && strpos($xPlat, ' ' . $tok . ' ') !== false) $inX = true;
        if ($inT && $inX) break;
      }
      if ($inT || $inX) {
        $df[$ck] = ($df[$ck] ?? 0) + 1;
        if ($inT) $tHits[$ck] = true;
        elseif ($inX) $xHits[$ck] = true;
      }
    }
    $kandidaten[$idx]['tHits'] = $tHits;
    $kandidaten[$idx]['xHits'] = $xHits;
  }

  foreach ($kandidaten as &$c) {
    $score = 0.0;
    $isKoken = $c['soort'] === 'koken';
    $wTitel = $isKoken ? 8.0 : 5.0;
    $wTekst = $isKoken ? 1.8 : 1.0;
    foreach ($concepten as $ck => $termen) {
      $idf = log(($nKand + 1.0) / (($df[$ck] ?? 0) + 1.0)) + 1.0;
      if (!empty($c['tHits'][$ck])) $score += $wTitel * $idf;
      elseif (!empty($c['xHits'][$ck])) $score += $wTekst * $idf;
    }
    if ($isKoken && !empty($c['tHits'])) {
      $tWoorden = count(preg_split('/\s+/u', trim($c['tPlat']), -1, PREG_SPLIT_NO_EMPTY) ?: []);
      $score += 2.5 * (count($c['tHits']) / max(1, $tWoorden));
    }
    $c['score'] = $score;
  }
  unset($c);

  usort($kandidaten, function ($a, $b) { return $b['score'] <=> $a['score']; });

  $vast = ak_kennis_kern($doelLabel, $zoekTekst) . "\n" . ak_kennis_steden_zuinig($zoekTekst, $doelLabel === 'publiek');

  if ($doelLabel === 'kofi') {
    $amaTitels = ak_kennis_ama_titels($opt);
    if ($amaTitels) $vast .= "\n\nONDERWERPEN VAN AMA (alleen titels, geen antwoorden)\n- " . implode("\n- ", $amaTitels);
  }

  $J = json_decode((string)@file_get_contents(ak_map() . '/he_ak_v.json'), true);
  $john = '';
  foreach (is_array($J) && isset($J['v']) ? $J['v'] : [] as $x) {
    if (!empty($x['a'])) $john .= 'VRAAG: ' . $x['v'] . "\nANTWOORD: " . $x['a'] . "\n\n";
  }
  if ($john !== '') $vast .= "\n\nANTWOORDEN VAN JOHN\n" . $john;

  // Hooguit 8 best passende stukken, tot ~18.000 tekens totaal. Nooit midden in een stuk knippen!
  $gekozen = [];
  $totaalLen = strlen($vast);
  $maxLen = 18000;
  foreach ($kandidaten as $c) {
    if (count($gekozen) >= 8) break;
    if ($c['score'] <= 0 && count($gekozen) >= 3) break;
    $stuk = $c['tekst'];
    if ($totaalLen + strlen($stuk) + 2 > $maxLen && count($gekozen) >= 1) continue;
    $gekozen[] = $stuk;
    $totaalLen += strlen($stuk) + 2;
  }

  return $vast . "\n\nPASSENDE STUKKEN KENNIS\n" . implode("\n\n", $gekozen);
}

// Alleen hele prijsvragen. Extra woorden over stroom, bouw of reparatie passen niet.
function ak_wasprijs_vraag($vraag) {
  $q = trim(ak_plat($vraag));
  if (strlen($q) > 120 || substr_count($vraag, '?') > 1) return false;
  $patronen = [
    '(?:en )?(?:(?:wat|hoeveel) kost (?:het huren van )?(?:(?:de |een )?wasmachine|wassen)|(?:wat is de )?(?:huur)?prijs van de wasmachine|(?:de |een )?wasmachine (?:wat|hoeveel) kost (?:die|dat|hij)|(?:wat|hoeveel) betaal ik voor de wasmachine)(?: per maand| in de maand| maandelijks)?',
    '(?:and )?(?:how much (?:is (?:washing|(?:the |a )?washing machine)|does (?:the |a )?washing machine cost|does it cost to rent (?:the |a )?washing machine)|(?:what is the |whats the )?(?:monthly )?(?:rental )?(?:price|cost) of (?:the |a )?washing machine|(?:the )?washing machine how much (?:is it|does it cost))(?: per month| a month| monthly)?',
    '(?:et )?(?:combien (?:coute (?:la |une |un |le )?(?:machine a laver|lave linge)|pour la machine a laver)|(?:quel est le )?prix (?:mensuel )?de la machine a laver|(?:la machine a laver|le lave linge) (?:ca coute combien|cest combien|combien ca coute))(?: par mois| au mois| chaque mois)?',
    '(?:y )?(?:cuanto (?:cuesta|vale) (?:alquilar )?(?:la |una )?lavadora|(?:cual es el )?precio (?:mensual )?de la lavadora|la lavadora cuanto (?:cuesta|vale))(?: al mes| por mes| cada mes)?',
    '(?:na )?(?:(?:bei|gharama) ya (?:kukodisha )?mashine ya kufu(?:lia|a)(?: ni (?:shilingi )?ngapi)?|(?:kukodisha )?mashine ya kufu(?:lia|a) (?:inagharimu kiasi gani|ni bei gani|ni (?:shilingi )?ngapi)|mashine ya kufu(?:lia|a) kwa mwezi ni (?:bei gani|ngapi))(?: kwa mwezi| kila mwezi)?',
  ];
  foreach ($patronen as $patroon) if (preg_match('~^' . $patroon . '$~u', $q)) return true;
  return false;
}

function ak_wasprijs_antwoord($L) {
  $b = ak_zuinig_bedragen();
  $wG = $b['was_ghs']; $wE = $b['was_eur'];
  $antwoorden = [
    'nl' => "Je huurt de wasmachine niet per maand en die moeten we nog bouwen. Je betaalt achteraf per teil. Schatting: ongeveer $wE per teil. Het bedrag verschilt per stad.",
    'en' => "You do not rent the washing machine per month and we still need to build it. You pay afterwards per tub. Estimate: about $wE per tub. The amount differs per city.",
    'fr' => "Tu ne loues pas la machine à laver au mois et nous devons encore la construire. Tu paies après usage par bassine. Estimation : environ $wE par bassine. Le montant varie selon la ville.",
    'es' => "No alquilas la lavadora por mes y aún tenemos que construirla. Pagas después por barreño. Estimación: unos $wE por barreño. El importe cambia según la ciudad.",
    'sw' => "Hukodishi mashine ya kufulia kwa mwezi na bado tunahitaji kuijenga. Unalipa baadaye kwa beseni. Makadirio: karibu $wE kwa beseni. Kiasi kinatofautiana kwa kila jiji."
  ];
  return $antwoorden[$L] ?? $antwoorden['en'];
}

/* 30 vaste antwoorden zonder AI. Past alleen op de hele vraag; bij twijfel null (naar AI). */
function ak_vast_antwoord($vraag, $L, $coach = 'ama') {
  $q = trim(ak_plat($vraag));
  if ($q === '' || strlen($q) > 120) return null;
  if (substr_count($vraag, '?') > 1) return null;
  // Vragen over aarde, schokken, repareren of bouwen gaan altijd naar de AI met volledige kennis
  if (preg_match('~\b(?:aarde|aardlek|schok|earth|ground|shock|terre|tierra|reparer|reparatie|repair|bouwen|build|construire|construir|kujenga|ukarabati)\b~u', $q)) return null;

  $L = in_array($L, ['nl','en','fr','es','sw'], true) ? $L : 'en';
  if (ak_wasprijs_vraag($vraag)) return ak_wasprijs_antwoord($L);
  $b = ak_zuinig_bedragen();
  $wG = $b['was_ghs']; $wE = $b['was_eur'];
  $aG = $b['ak_ghs'];  $aE = $b['ak_eur'];

  $regels = [
    // 2. Huurprijs algemeen
    ['~^(?:hoeveel kost het huren|wat kost huren|wat kost het huren|wat kost een abonnement|how much does renting cost|what does renting cost|combien coute la location|cuanto cuesta alquilar|kukodisha ni bei gani)\??$~u', [
      'nl' => "Voor de Alles-Koker is de schatting $aE per week, stroom komt er nog bij. Voor de wasmachine (die moeten we nog bouwen) betaal je per teil: schatting $wE. De bedragen verschillen per stad.",
      'en' => "For the All-Cooker the estimate is $aE per week, electricity is extra. For the washing machine (we still need to build it) you pay per tub: estimate $wE. The amounts differ per city.",
      'fr' => "Pour l’All-Cooker, l’estimation est de $aE par semaine, électricité en plus. Pour la machine à laver (à construire encore), tu paies par bassine : estimation $wE. Les montants varient selon la ville.",
      'es' => "Para el All-Cooker la estimación es de $aE por semana, la electricidad va aparte. Para la lavadora (aún por construir) pagas por barreño: estimación $wE. Los importes cambian según la ciudad.",
      'sw' => "Kwa All-Cooker makadirio ni $aE kwa wiki, umeme ni ziada. Kwa mashine ya kufulia (bado tunahitaji kuijenga) unalipa kwa beseni: makadirio $wE. Viwango vinatofautiana kwa kila jiji."
    ]],
    // 3. Wat is Premium
    ['~^(?:wat is premium|wat is de alles koker premium|what is premium|c est quoi premium|que es premium|premium ni nini)\??$~u', [
      'nl' => "De Alles-Koker Premium kan twee pannen tegelijk verwarmen. De Start is voor één pan.",
      'en' => "The All-Cooker Premium can heat two pots at the same time. Start is for one pot.",
      'fr' => "L’All-Cooker Premium peut chauffer deux casseroles en même temps. Start est pour une casserole.",
      'es' => "El All-Cooker Premium puede calentar dos ollas a la vez. Start es para una olla.",
      'sw' => "All-Cooker Premium inaweza kupasha sufuria mbili kwa wakati mmoja. Start ni ya sufuria moja."
    ]],
    // 4. Kopen of huren
    ['~^(?:kan ik een machine kopen|kan ik de wasmachine kopen|kan ik het kopen|is het te koop|kopen of huren|can i buy a machine|can i buy it|is it for sale|buy or rent|puis je acheter|puedo comprar|naweza kununua)\??$~u', [
      'nl' => "Wij verhuren alleen. Je koopt geen machine en gaat geen schuld aan. Onderhoud en reparatie zitten in de huur.",
      'en' => "We only rent out. You do not buy a machine and take on no debt. Maintenance and repairs are included in the rent.",
      'fr' => "Nous louons seulement. Tu n’achètes pas de machine et tu ne prends aucune dette. L’entretien et les réparations sont compris.",
      'es' => "Solo alquilamos. No compras la máquina ni adquieres deudas. El mantenimiento y las reparaciones están incluidos.",
      'sw' => "Tunakodisha tu. Hununui mashine na huchukui deni. Matengenezo na ukarabati vimo ndani ya kodi."
    ]],
    // 5. PayGo / betaal wat je gebruikt
    ['~^(?:(?:is dit (?:een )?|werken jullie met |gebruiken jullie |doen jullie (?:aan )?|hebben jullie |waarom (?:geen|zeggen jullie (?:niet|geen)) |is this (?:a )?|do you (?:use|have|do) |are you |why not |why no |est ce (?:que c est )?(?:un systeme |du )?|c est (?:un systeme |du )?|utilisez vous (?:le )?|faites vous (?:du )?|pourquoi pas (?:le )?|es (?:esto )?(?:un sistema )?|usan |utilizan |por que no |je (?:hii ni |mnatumia |mna )?|hii ni |mnatumia |kwa nini si )?(?:pay ?go|pay as you (?:go|use))(?: ?systeem| system)?(?: (?:of|or|ou|o|au) (?:pay ?go|pay as you (?:go|use))(?: ?systeem| system)?)?)\??$~u', [
      'nl' => "Wij zeggen: betaal wat je gebruikt (in het Engels: pay as you use), niet PayGo. Bij ons is er geen aanbetaling of borg, je huurt met onderhoud erin, en niets gaat op afstand uit. Wassen betaal je per teil, koken per week, allebei achteraf.",
      'en' => "We say: pay as you use, not PayGo. With us there is no deposit, you rent with maintenance included, and nothing is switched off from a distance. Washing is paid per tub and cooking per week, both afterwards.",
      'fr' => "Nous disons : tu paies ce que tu utilises, pas PayGo. Chez nous, il n’y a ni acompte ni caution, tu loues avec entretien compris, et rien ne se coupe à distance. Lavage par bassine, cuisine par semaine, après usage.",
      'es' => "Nosotros decimos: pagas lo que usas, no PayGo. Con nosotros no hay pago inicial ni fianza, alquilas con mantenimiento incluido y nada se apaga a distancia. Lavar por barreño, cocinar por semana, ambos después.",
      'sw' => "Sisi tunasema: unalipa unachotumia, si PayGo. Kwetu hakuna amana, unakodisha na matengenezo yamo ndani, na hakuna kinachozimwa kwa mbali. Kufua kwa beseni, kupika kwa wiki, vyote baadaye."
    ]],
    // 6. Wanneer begint het
    ['~^(?:wanneer begint het|wanneer komt de wasmachine|wanneer komt het koken|when does it start|when will it arrive|quand ca commence|cuando empieza|linaanza lini)\??$~u', [
      'nl' => "Dat weten we nog niet. We meten eerst prijzen in 8 steden en bouwen en testen stap voor stap.",
      'en' => "We do not know yet. First we measure prices in 8 cities and build and test step by step.",
      'fr' => "Nous ne le savons pas encore. Nous mesurons d’abord les prix dans 8 villes et nous construisons étape par étape.",
      'es' => "Aún no lo sabemos. Primero medimos precios en 8 ciudades y construimos y probamos paso a paso.",
      'sw' => "Bado hatujui. Kwanza tunapima bei katika miji 8 na kujenga na kujaribu hatua kwa hatua."
    ]],
    // 7. Hoe betaal ik
    ['~^(?:hoe betaal ik|hoe werkt betalen|how do i pay|comment payer|como pago|ninalipaje)\??$~u', [
      'nl' => "Je betaalt achteraf met mobiel geld (MoMo, M-Pesa, Orange Money of Wave), en bij wassen ook contant. Wassen per teil, koken per week.",
      'en' => "You pay afterwards by mobile money (MoMo, M-Pesa, Orange Money or Wave), and for washing also in cash. Washing per tub, cooking per week.",
      'fr' => "Tu paies après usage par argent mobile (MoMo, M-Pesa, Orange Money ou Wave), et aussi en espèces pour le lavage. Lavage par bassine, cuisine par semaine.",
      'es' => "Pagas después por dinero móvil (MoMo, M-Pesa, Orange Money o Wave), y para lavar también en efectivo. Lavar por barreño, cocinar por semana.",
      'sw' => "Unalipa baadaye kwa pesa za simu (MoMo, M-Pesa, Orange Money au Wave), na kwa kufua pia taslimu. Kufua kwa beseni, kupika kwa wiki."
    ]],
    // 8. Aanbetaling / borg / lenen
    ['~^(?:moet ik aanbetalen|is er een borg|moet ik lenen|do i need a deposit|is there a deposit|faut il un acompte|hay fianza|je kuna amana)\??$~u', [
      'nl' => "Nee, nooit. Er is geen aanbetaling, geen borg en geen lening. Je betaalt pas achteraf.",
      'en' => "No, never. There is no deposit and no loan. You only pay afterwards.",
      'fr' => "Non, jamais. Il n’y a ni acompte, ni caution, ni prêt. Tu paies seulement après usage.",
      'es' => "No, nunca. No hay pago inicial, ni fianza ni préstamo. Solo pagas después.",
      'sw' => "Hapana, kamwe. Hakuna amana wala mkopo. Unalipa baadaye tu."
    ]],
    // 9. Onderhoud / kapot (zonder belofte over snel vervangen)
    ['~^(?:wat als het kapot gaat|wat als de machine kapot gaat|zit onderhoud erin|what if it breaks|is maintenance included|et si ca casse|y si se rompe|ikiwa itaharibika)\??$~u', [
      'nl' => "Onderhoud en reparatie zitten in de huur inbegrepen. Meld een probleem meteen bij de Mama of de organisatie, dan lossen we het samen op.",
      'en' => "Maintenance and repairs are included in the rent. Report a problem straight away to the Mama or the organisation, and we will solve it together.",
      'fr' => "L’entretien et les réparations sont compris dans la location. Signale tout problème tout de suite à la Mama ou à l’organisation, et nous le résoudrons ensemble.",
      'es' => "El mantenimiento y las reparaciones están incluidos en el alquiler. Avisa en seguida a la Mama o a la organización y lo resolvemos juntos.",
      'sw' => "Matengenezo na ukarabati vimo ndani ya kodi. Ripoti tatizo mara moja kwa Mama au shirika, tutalitatua pamoja."
    ]],
    // 10. Wat is Hi Happy Electra
    ['~^(?:wat is hi happy electra|wat is happy electra|what is hi happy electra|what is happy electra|c est quoi happy electra|que es happy electra|happy electra ni nini)\??$~u', [
      'nl' => "Hi Happy Electra is een kleinschalig initiatief voor wassen, naaien en koken op stroom en zonnestroom in Afrika, zonder schulden en samen met de wijk.",
      'en' => "Hi Happy Electra is a small-scale initiative for washing, sewing and cooking on electricity and solar power in Africa, without debt and together with the neighbourhood.",
      'fr' => "Hi Happy Electra est une petite initiative pour laver, coudre et cuisiner à l’électricité et à l’énergie solaire en Afrique, sans dette et avec le quartier.",
      'es' => "Hi Happy Electra es una iniciativa pequeña para lavar, coser y cocinar con electricidad y energía solar en África, sin deudas y con el barrio.",
      'sw' => "Hi Happy Electra ni mradi mdogo wa kufua, kushona na kupika kwa umeme na nishati ya jua barani Afrika, bila madeni na pamoja na mtaa."
    ]],
    // 11. Welke steden
    ['~^(?:in welke steden|welke steden|which cities|what cities|dans quelles villes|en que ciudades|miji ipi)\??$~u', [
      'nl' => "We verzamelen gegevens in 8 steden: Kumasi, Kitale, Conakry, Dakar, Lagos, Nairobi, Kampala en Kigali.",
      'en' => "We collect data in 8 cities: Kumasi, Kitale, Conakry, Dakar, Lagos, Nairobi, Kampala and Kigali.",
      'fr' => "Nous collectons des données dans 8 villes : Kumasi, Kitale, Conakry, Dakar, Lagos, Nairobi, Kampala et Kigali.",
      'es' => "Recogemos datos en 8 ciudades: Kumasi, Kitale, Conakry, Dakar, Lagos, Nairobi, Kampala y Kigali.",
      'sw' => "Tunakusanya data katika miji 8: Kumasi, Kitale, Conakry, Dakar, Lagos, Nairobi, Kampala na Kigali."
    ]],
    // 12. Data Collector vergoeding
    ['~^(?:hoe verdien ik|wat is de vergoeding|how do i earn|comment gagner|como gano|ninapataje malipo)\??$~u', [
      'nl' => "Je doet losse taken in je buurt, zoals winkelprijzen meten of korte gesprekken voeren. Per goedgekeurde taak krijg je een vaste vergoeding via mobiel geld, inclusief telefoondata.",
      'en' => "You do separate tasks in your area, like checking shop prices or short interviews. Per approved task you get a fixed fee via mobile money, including phone data.",
      'fr' => "Tu fais des tâches séparées dans ton quartier, comme relever des prix ou faire de courts entretiens. Par tâche approuvée, tu reçois une indemnité fixe par argent mobile, données comprises.",
      'es' => "Haces tareas separadas en tu barrio, como medir precios o hacer entrevistas cortas. Por cada tarea aprobada recibes un pago fijo por dinero móvil, con datos incluidos.",
      'sw' => "Unafanya kazi moja moja katika mtaa wako, kama kukagua bei za maduka au mahojiano mafupi. Kwa kila kazi iliyoidhinishwa unapata malipo maalum kwa pesa za simu, pamoja na data."
    ]],
    // 13. Mama van de binnenplaats
    ['~^(?:wat doet de mama|wie is de mama|what does mama do|who is mama|que fait la mama|que hace la mama|mama anafanya nini)\??$~u', [
      'nl' => "De Mama en een familielid van 18+ zorgen samen voor de machine en het geld op de binnenplaats. Zij krijgen samen een vaste vergoeding per week en een klein deel per teil.",
      'en' => "The Mama and a family member (18+) look after the machine and money in the compound together. Together they receive a fixed weekly fee and a small share per tub.",
      'fr' => "La Mama et un membre de sa famille (18+) s’occupent ensemble de la machine et de l’argent dans la cour. Ensemble, ils reçoivent une indemnité fixe par semaine et une petite part par bassine.",
      'es' => "La Mama y un familiar (18+) cuidan juntos la máquina y el dinero en el patio. Juntos reciben un pago fijo por semana y una pequeña parte por barreño.",
      'sw' => "Mama na mwanafamilia (miaka 18+) wanatunza mashine na pesa kwenye kiwanja pamoja. Pamoja wanapata malipo ya wiki na sehemu ndogo kwa kila beseni."
    ]],
    // 14. Ideale binnenplaats
    ['~^(?:wat is de ideale binnenplaats|what is the ideal compound|quelle est la cour ideale|cual es el patio ideal|kiwanja bora ni kipi)\??$~u', [
      'nl' => "Een ideale binnenplaats heeft minstens 5 dagen per week water, minstens 2 wasvrouwen met samen 40 teilen per week, een Mama die er bijna elke dag is, een familielid van 18+ met smartphone, en een eigenaar die akkoord is.",
      'en' => "An ideal compound has water at least 5 days a week, at least 2 washerwomen with 40 tubs a week together, a Mama who is there almost every day, a family member 18+ with a smartphone, and an owner who agrees.",
      'fr' => "Une cour idéale a de l’eau au moins 5 jours par semaine, au moins 2 laveuses avec 40 bassines par semaine ensemble, une Mama presque chaque jour, un proche de 18+ avec smartphone, et l’accord du propriétaire.",
      'es' => "Un patio ideal tiene agua al menos 5 días a la semana, al menos 2 lavanderas con 40 barreños por semana juntas, una Mama casi cada día, un familiar de 18+ con smartphone y el acuerdo del dueño.",
      'sw' => "Kiwanja bora kina maji angalau siku 5 kwa wiki, wafuaji angalau 2 wenye mabeseni 40 kwa wiki pamoja, Mama anayekuwepo karibu kila siku, mwanafamilia wa 18+ mwenye simu janja, na kibali cha mwenye nyumba."
    ]],
    // 15. Hoe werkt de wasmachine (zonder 'ontwerp')
    ['~^(?:hoe werkt de wasmachine|how does the washing machine work|comment marche la machine a laver|como funciona la lavadora|mashine ya kufulia inafanyaje kazi)\??$~u', [
      'nl' => "Die moeten we nog bouwen. Eerst proberen we de Natte Kleding Pers uit. De wasmachine krijgt een ton van 120 liter in een laag gelast frame op één 24V-motor met zonnepaneel, en je betaalt per teil (schatting).",
      'en' => "We still need to build it. First we try the Wet Clothes Press. The washing machine will have a 120-litre drum in a low welded frame on one 24V motor with a solar panel, and you pay per tub (estimate).",
      'fr' => "Nous devons encore la construire. Nous essayons d’abord la presse à linge. La machine aura un tambour de 120 L sur un moteur 24V avec panneau solaire, et tu paies par bassine (estimation).",
      'es' => "Aún tenemos que construirla. Primero probamos la prensa de ropa mojada. La lavadora tendrá un tambor de 120 L con un motor de 24V y panel solar, y pagas por barreño (estimación).",
      'sw' => "Bado tunahitaji kuijenga. Kwanza tunajaribu kifaa cha kukamua nguo. Mashine itakuwa na pipa la lita 120 kwenye motor ya 24V na paneli ya jua, na unalipa kwa beseni (makadirio)."
    ]],
    // 16. Natte Kleding Pers
    ['~^(?:wat is de natte kleding pers|what is the wet clothes press|c est quoi la presse a linge|que es la prensa de ropa|kifaa cha kukamua nguo ni nini)\??$~u', [
      'nl' => "De Natte Kleding Pers perst water uit natte kleding met de hand, zonder stroom. Die moeten we nog bouwen en testen voordat we de wasmachine bouwen.",
      'en' => "The Wet Clothes Press presses water out of wet clothes by hand, without electricity. We still need to build and test it before building the washing machine.",
      'fr' => "La presse à linge humide presse l’eau hors du linge à la main, sans électricité. Nous devons encore la construire et la tester avant la machine à laver.",
      'es' => "La prensa de ropa mojada exprime el agua de la ropa a mano, sin electricidad. Aún tenemos que construirla y probarla antes de la lavadora.",
      'sw' => "Kifaa cha kukamua nguo hukamua maji kutoka kwenye nguo kwa mkono, bila umeme. Bado tunahitaji kukijenga na kukijaribu kabla ya mashine ya kufulia."
    ]],
    // 17. Solar Naai-Hub status (zonder 'ontwerp')
    ['~^(?:wat is de solar naai hub|what is the solar sewing hub|c est quoi le hub couture|que es el hub de costura|kituo cha ushonaji ni nini)\??$~u', [
      'nl' => "De Solar Naai-Hub moeten we nog bouwen: één gedeeld zonnepaneel en accu met 4 eigen 24V-aansluitingen voor 4 kleermakers.",
      'en' => "We still need to build the Solar Sewing Hub: one shared solar panel and battery with 4 separate 24V sockets for 4 tailors.",
      'fr' => "Nous devons encore construire le Hub Couture Solaire : un panneau solaire et une batterie partagés avec 4 prises 24V pour 4 tailleurs.",
      'es' => "Aún tenemos que construir el Hub de Costura Solar: un panel solar y batería compartidos con 4 tomas de 24V para 4 sastres.",
      'sw' => "Bado tunahitaji kujenga Kituo cha Ushonaji cha Jua: paneli moja ya jua na betri yenye soketi 4 za 24V kwa mafundi 4."
    ]],
    // 18. Strijkijzer op Naai-Hub (zonder 'ontwerp')
    ['~^(?:kan een strijkijzer op de naai hub|can i plug in an iron|puis je brancher un fer|puedo conectar una plancha|naweza kuchomeka pasi)\??$~u', [
      'nl' => "Nee, een gewoon elektrisch strijkijzer (230V) gebruikt te veel stroom. De Naai-Hub (die moeten we nog bouwen) is 24V voor naaien, een werklamp en telefoon laden.",
      'en' => "No, an ordinary electric iron (230V) uses too much power. The Sewing Hub (we still need to build it) is 24V for sewing, a work lamp and phone charging.",
      'fr' => "Non, un fer à repasser électrique ordinaire (230V) consomme trop. Le Hub Couture (que nous devons encore construire) est en 24V pour coudre, une lampe et charger un téléphone.",
      'es' => "No, una plancha eléctrica normal (230V) usa demasiada corriente. El Hub de Costura (que aún debemos construir) es de 24V para coser, una lámpara y cargar el teléfono.",
      'sw' => "Hapana, pasi ya kawaida ya umeme (230V) inatumia umeme mwingi sana. Kituo cha Ushonaji (bado tunahitaji kukijenga) ni 24V kwa kushona, taa na kuchaji simu."
    ]],
    // 19. Stoppen / opzeggen
    ['~^(?:kan ik stoppen|mag ik stoppen|can i stop|puis je arreter|puedo parar|naweza kuacha)\??$~u', [
      'nl' => "Ja, je kunt op elk moment stoppen zonder kosten of schuld.",
      'en' => "Yes, you can stop at any time with no costs or debt.",
      'fr' => "Oui, tu peux arrêter à tout moment sans frais ni dette.",
      'es' => "Sí, puedes parar en cualquier momento sin costes ni deudas.",
      'sw' => "Ndiyo, unaweza kuacha wakati wowote bila gharama wala deni."
    ]],
    // 20. Leeftijd
    ['~^(?:vanaf welke leeftijd|hoe oud moet ik zijn|what age|how old do i need to be|quel age|que edad|umri gani)\??$~u', [
      'nl' => "Meedoen met taken en vragenlijsten is vanaf 18 jaar.",
      'en' => "Taking part in tasks and questionnaires is for ages 18 and older.",
      'fr' => "La participation aux tâches et questionnaires est à partir de 18 ans.",
      'es' => "Participar en tareas y cuestionarios es a partir de los 18 años.",
      'sw' => "Kushiriki katika kazi na dodoso ni kuanzia umri wa miaka 18."
    ]],
    // 21. Bewolkte dag
    ['~^(?:wat als het bewolkt is|wat bij bewolking|what if it is cloudy|et s il y a des nuages|y si esta nublado|ikiwa kuna mawingu)\??$~u', [
      'nl' => "Bij de wasmachine vangen twee accu's een deel op; voor koken blijft je eigen gas- of houtskoolpit bruikbaar als reserve.",
      'en' => "For the washing machine, two batteries cover part of it; for cooking, your own gas or charcoal stove stays usable as backup.",
      'fr' => "Pour la machine à laver, deux batteries prennent une partie du relais ; pour cuisiner, ton propre réchaud à gaz ou charbon reste utilisable en secours.",
      'es' => "En la lavadora, dos baterías cubren una parte; para cocinar, tu propia cocina de gas o carbón sigue sirviendo de respaldo.",
      'sw' => "Kwa mashine ya kufulia, betri mbili husaidia sehemu; kwa kupika, jiko lako la gesi au mkaa linaendelea kutumika kama akiba."
    ]],
    // 22. Alles-Beschermer (vervangt 'geen aarde' dat bij de AI blijft)
    ['~^(?:wat is de alles beschermer|what is the all protector|c est quoi l all protector|que es el all protector|all protector ni nini)\??$~u', [
      'nl' => "De Alles-Beschermer is een vermogensregelaar met een draaiknop voor je eigen elektrische waterkoker op netstroom. Altijd maar één apparaat op één regelaar.",
      'en' => "The All-Protector is a power regulator with a knob for your own electric kettle on grid power. Always only one appliance on one regulator.",
      'fr' => "L’All-Protector est un régulateur de puissance avec un bouton pour ta propre bouilloire électrique sur secteur. Toujours un seul appareil par régulateur.",
      'es' => "El All-Protector es un regulador de potencia con perilla para tu propio hervidor eléctrico en la red. Siempre solo un aparato por regulador.",
      'sw' => "All-Protector ni kidhibiti cha nguvu chenye kitufe kwa birika lako la umeme la mtandao. Kifaa kimoja tu kwenye kidhibiti kimoja."
    ]],
    // 23. Zonder internet
    ['~^(?:werkt de site zonder internet|werkt dit offline|does it work offline|without internet|sans internet|sin internet|bila intaneti)\??$~u', [
      'nl' => "Ja. Na de eerste keer (hooguit 5 MB) werkt de pagina ook zonder internet. Je antwoorden worden op je telefoon bewaard en verstuurd zodra je weer verbinding hebt.",
      'en' => "Yes. After the first visit (at most 5 MB) the page also works without internet. Your answers stay on your phone and are sent once you are back online.",
      'fr' => "Oui. Après la première visite (5 Mo max), la page fonctionne sans internet. Tes réponses restent sur ton téléphone et partent dès que tu as du réseau.",
      'es' => "Sí. Tras la primera visita (máximo 5 MB) la página funciona sin internet. Tus respuestas se guardan en tu teléfono y se envían al volver la conexión.",
      'sw' => "Ndiyo. Baada ya mara ya kwanza (isizidi 5 MB) ukurasa unafanya kazi bila intaneti. Majibu yako yanahifadhiwa kwenye simu na kutumwa ukipata mtandao."
    ]],
    // 24. Privacy / code
    ['~^(?:blijf ik anoniem|wat is mijn code|am i anonymous|what is my code|suis je anonyme|soy anonimo|je ni siri)\??$~u', [
      'nl' => "Ja, je blijft anoniem. Je krijgt één vaste code van 4 tekens op je telefoon, zonder naam, account of wachtwoord.",
      'en' => "Yes, you stay anonymous. You get one personal 4-character code on your phone, with no name, account or password.",
      'fr' => "Oui, tu restes anonyme. Tu reçois un code personnel de 4 caractères sur ton téléphone, sans nom, compte ni mot de passe.",
      'es' => "Sí, sigues siendo anónimo. Recibes un código personal de 4 caracteres en tu teléfono, sin nombre, cuenta ni contraseña.",
      'sw' => "Ndiyo, unabaki bila jina. Unapata msimbo wa herufi 4 kwenye simu yako, bila jina, akaunti wala nenosiri."
    ]],
    // 25. Start-up beginnen (besluit John 2-1-2027: team van 2-3 bouwt = gestart, nog geen start-up gestart, geen beloftes over inkomen)
    ['~^(?:kan ik een start up beginnen|kan ik een startup beginnen|kan ik zelf beginnen|can i start a start up|can i start a startup|puis je lancer une start up|puis je lancer une startup|puedo empezar una start up|puedo empezar un negocio|naweza kuanza start up|naweza kuanza biashara)\??$~u', [
      'nl' => "Wij helpen jongvolwassenen in Afrika een eigen start-up te beginnen met een team van 2 of 3 mensen. Er is nog geen start-up gestart. Nu kun je beginnen met betaalde taken vanaf 18 jaar. Wij doen geen beloftes over inkomen.",
      'en' => "We help young adults in Africa start their own start-up with a team of 2 or 3 people. No start-up has started yet. Right now you can start with paid tasks from age 18. We make no promises about income.",
      'fr' => "Nous aidons de jeunes adultes en Afrique à lancer leur start-up en équipe de 2 ou 3 personnes. Aucune start-up n’a encore démarré. Maintenant tu peux commencer par des tâches rémunérées dès 18 ans. Nous ne promettons aucun revenu.",
      'es' => "Ayudamos a jóvenes adultos en África a iniciar su start-up con un equipo de 2 o 3 personas. Aún no ha empezado ninguna start-up. Ahora puedes empezar con tareas remuneradas desde los 18 años. No prometemos ingresos.",
      'sw' => "Tunasaidia vijana barani Afrika kuanzisha start-up yao wakiwa timu ya watu 2 au 3. Bado hakuna start-up iliyoanza. Sasa unaweza kuanza na kazi zenye malipo kuanzia miaka 18. Hatuahidi mapato."
    ]],
    // 25b. Wat is een start-up (besluit John 2-1-2027: bouwen met 2 of 3 mensen telt al als gestart)
    ['~^(?:wat is een start up|wat is een startup|what is a start up|what is a startup|c ?est quoi une start up|qu ?est ce qu ?une start up|c ?est quoi une startup|que es una start up|que es una startup|start up ni nini|startup ni nini)\??$~u', [
      'nl' => "Bij ons is een start-up een team van 2 of 3 jongvolwassenen in Afrika dat machines voor wassen, naaien of koken bouwt en verhuurt in de eigen wijk. Een start-up is gestart zodra het team aan het bouwen is. Er is nog geen start-up gestart.",
      'en' => "With us, a start-up is a team of 2 or 3 young adults in Africa who build and rent out machines for washing, sewing or cooking in their own neighbourhood. A start-up has started as soon as the team is building. No start-up has started yet.",
      'fr' => "Chez nous, une start-up est une équipe de 2 ou 3 jeunes adultes en Afrique qui construisent et louent des machines pour laver, coudre ou cuisiner dans leur quartier. Une start-up a démarré dès que l’équipe construit. Aucune start-up n’a encore démarré.",
      'es' => "Con nosotros, una start-up es un equipo de 2 o 3 jóvenes adultos en África que construyen y alquilan máquinas para lavar, coser o cocinar en su propio barrio. Una start-up ha empezado en cuanto el equipo está construyendo. Aún no ha empezado ninguna start-up.",
      'sw' => "Kwetu, start-up ni timu ya vijana 2 au 3 barani Afrika wanaojenga na kukodisha mashine za kufua, kushona au kupika katika mtaa wao. Start-up inakuwa imeanza mara tu timu inapoanza kujenga. Bado hakuna start-up iliyoanza."
    ]],
    // 25c. Wat is stap 1
    ['~^(?:wat is stap 1|wat is de eerste stap|hoe begin ik|what is step 1|what is the first step|quelle est l ?etape 1|quelle est la premiere etape|cual es el paso 1|cual es el primer paso|hatua ya kwanza ni ipi|hatua ya 1 ni ipi)\??$~u', [
      'nl' => "Stap 1 is nu beginnen met losse betaalde taken in je stad (vanaf 18 jaar), zoals prijzen meten of korte gesprekken voeren. Zo leer je het werk kennen en bouwen we stap voor stap toe naar een start-up-team van 2 of 3 mensen.",
      'en' => "Step 1 right now is starting with separate paid tasks in your city (from age 18), like checking prices or short interviews. That way you learn the work as we build step by step towards a start-up team of 2 or 3 people.",
      'fr' => "L’étape 1 est de commencer maintenant par des tâches rémunérées dans ta ville (dès 18 ans), comme relever des prix ou faire de courts entretiens. Tu découvres ainsi le travail pour bâtir pas à pas une équipe start-up de 2 ou 3 personnes.",
      'es' => "El paso 1 ahora es empezar con tareas remuneradas en tu ciudad (desde los 18 años), como medir precios o hacer entrevistas cortas. Así conoces el trabajo y avanzamos paso a paso hacia un equipo start-up de 2 o 3 personas.",
      'sw' => "Hatua ya 1 sasa ni kuanza na kazi moja moja zenye malipo katika mji wako (kuanzia miaka 18), kama kukagua bei au mahojiano mafupi. Hivyo unajifunza kazi tunapojenga hatua kwa hatua kuelekea timu ya start-up ya watu 2 au 3."
    ]],
    // 25d. Wie is de eigenaar van de machine (besluit John 2-1-2027: blijft altijd van het project)
    ['~^(?:wie is de eigenaar van de machine|van wie is de machine|who owns the machine|who is the owner of the machine|a qui appartient la machine|qui est proprietaire de la machine|qui est le proprietaire de la machine|quien es el dueno de la maquina|de quien es la maquina|nani mmiliki wa mashine|mashine ni ya nani)\??$~u', [
      'nl' => "De machine blijft altijd van het project. De start-up verhuurt hem in de eigen wijk. Waarom: niemand heeft schuld, en we zorgen samen voor onderhoud.",
      'en' => "The machine always belongs to the project. The start-up rents it out in its own neighbourhood. Why: nobody has debt, and we take care of maintenance together.",
      'fr' => "La machine reste toujours la propriété du projet. La start-up la loue dans son quartier. Pourquoi : personne n’a de dette, et nous assurons l’entretien ensemble.",
      'es' => "La máquina siempre pertenece al proyecto. La start-up la alquila en su propio barrio. Por qué: nadie tiene deudas, y cuidamos el mantenimiento juntos.",
      'sw' => "Mashine inabaki kuwa mali ya mradi siku zote. Start-up inaikodisha katika mtaa wake. Kwa nini: hakuna mtu mwenye deni, na tunatunza matengenezo pamoja."
    ]],
    // 26. Gereedschap bouwers
    ['~^(?:moet ik zelf gereedschap hebben|do i need my own tools|dois je avoir mes outils|necesito mis propias herramientas|je ninahitaji vifaa vyangu)\??$~u', [
      'nl' => "Nee, het project betaalt of huurt het gereedschap. Het blijft van het project zodat volgende bouwers het ook kunnen gebruiken.",
      'en' => "No, the project pays for or rents the tools. They stay with the project so the next builders can use them too.",
      'fr' => "Non, le projet paie ou loue les outils. Ils restent au projet pour les constructeurs suivants.",
      'es' => "No, el proyecto paga o alquila las herramientas. Quedan en el proyecto para los siguientes constructores.",
      'sw' => "Hapana, mradi unalipia au kukodisha vifaa. Vinabaki kwenye mradi ili mafundi wengine pia wavitumie."
    ]],
    // 27. Wat is de Alles-Koker
    ['~^(?:wat is de alles koker|wat is een alles koker|what is the all cooker|c est quoi l all cooker|que es el all cooker|all cooker ni nini)\??$~u', [
      'nl' => "De Alles-Koker is een elektrische rijstkoker met een draaiknop voor hard en zacht koken. De Start en Premium worden al gebruikt.",
      'en' => "The All-Cooker is an electric rice cooker with a dial for high and low heat. Start and Premium are already in use.",
      'fr' => "L’All-Cooker est un cuiseur à riz électrique avec un bouton pour feu fort et doux. Start et Premium sont déjà utilisés.",
      'es' => "El All-Cooker es una arrocera eléctrica con perilla para fuego alto y bajo. Start y Premium ya están en uso.",
      'sw' => "All-Cooker ni jiko la umeme la wali lenye kidhibiti cha moto mkali na mdogo. Start na Premium tayari zinatumika."
    ]],
    // 28. ZonTap en ZonKist (zonder 'ontwerp')
    ['~^(?:wat is de zontap|wat is de zonkist|what is suntap|what is sun cooker|c est quoi suntap|que es suntap|suntap ni nini)\??$~u', [
      'nl' => "De ZonTap (heet water uit een kraan) en ZonKist (koken in een warme kist) werken op zonnestroom. Die moeten we nog bouwen.",
      'en' => "The SunTap (hot water from a tap) and Sun-Cooker (cooking in an insulated box) run on solar power. We still need to build them.",
      'fr' => "Le SunTap (eau chaude au robinet) et le Sun-Cooker (cuisson en boîte isolée) fonctionnent à l’énergie solaire. Nous devons encore les construire.",
      'es' => "El SunTap (agua caliente de grifo) y el Sun-Cooker (cocinar en caja térmica) funcionan con energía solar. Aún tenemos que construirlos.",
      'sw' => "SunTap (maji ya moto kutoka bombani) na Sun-Cooker (kupika kwenye sanduku la joto) zinatumia nishati ya jua. Bado tunahitaji kuijenga."
    ]],
    // 29. Hoe snel uitbetaald
    ['~^(?:hoe snel word ik uitbetaald|wanneer krijg ik betaald|how fast do i get paid|quand suis je paye|cuando me pagan|nitalipwa lini)\??$~u', [
      'nl' => "John bekijkt je taak binnen 2 dagen. Na goedkeuring krijg je je vergoeding binnen 2 dagen via mobiel geld. Wij betalen de transactiekosten.",
      'en' => "John checks your task within 2 days. After approval you get your fee within 2 days via mobile money. We pay the transaction fees.",
      'fr' => "John vérifie ta tâche sous 2 jours. Après validation, tu reçois ton indemnité sous 2 jours par argent mobile. Nous payons les frais.",
      'es' => "John revisa tu tarea en 2 días. Tras aprobarla recibes tu pago en 2 días por dinero móvil. Nosotros pagamos la comisión.",
      'sw' => "John anakagua kazi yako ndani ya siku 2. Baada ya kuidhinishwa unapata malipo ndani ya siku 2 kwa pesa za simu. Sisi tunalipa makato."
    ]],
    // 30. Samenwerken organisatie / school / fonds
    ['~^(?:kunnen we samenwerken|samenwerken als school|samenwerken als organisatie|can we partner|can we collaborate|pouvons nous collaborer|podemos colaborar|tunaweza kushirikiana)\??$~u', [
      'nl' => "Ja, heel graag, zowel in onze 8 steden als met scholen en organisaties. Gebruik op de site de knop 'Organisatie, school of fonds?' of stuur John een bericht.",
      'en' => "Yes, gladly, both in our 8 cities and with schools and organisations. Use the 'Organisation, school or fund?' button on the site or message John.",
      'fr' => "Oui, avec plaisir, dans nos 8 villes comme avec des écoles et organisations. Utilise le bouton « Organisation, école ou fonds ? » sur le site ou écris à John.",
      'es' => "Sí, con gusto, tanto en nuestras 8 ciudades como con escuelas y organizaciones. Usa el botón «¿Organización, escuela o fondo?» en la web o escribe a John.",
      'sw' => "Ndiyo, kwa furaha, katika miji yetu 8 na pia na shule na mashirika. Tumia kitufe cha 'Shirika, shule au mfuko?' kwenye tovuti au mwandikie John."
    ]]
  ];

  foreach ($regels as $r) {
    if (preg_match($r[0], $q)) return $r[1][$L] ?? $r[1]['en'];
  }
  return null;
}
