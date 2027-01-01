<?php
/**
 * Zuinige modus voor Ama en Kofi (opdracht 122):
 * 1. 30 vaste antwoorden zonder AI (alleen bij duidelijke match; bedragen uit koken.json / rekenhart.js / steden.js).
 * 2. Alleen passende stukken kennis (kernfeiten + hooguit 8 best passende stukken, ~20.000 tekens, 5-talige zoekwoorden + vorige vraag).
 */

function ak_is_zuinig() {
  if (isset($GLOBALS['AK_PROEF']['zuinig'])) return (bool)$GLOBALS['AK_PROEF']['zuinig'];
  return !empty(ak_stand()['zuinig']);
}

/* 5-talige synoniemen zodat zoeken in NL-kennis ook werkt voor EN/FR/ES/SW vragen en vervolgvragen. */
function ak_zuinig_synoniemen() {
  return [
    'binnenplaats' => ['binnenplaats','erf','compound','courtyard','cour','patio','kiwanja','ideale','ideal','geschikt','suitable','water','mama'],
    'wasmachine'   => ['wasmachine','wassen','teil','wasvrouw','washing','wash','tub','washerwoman','laver','machine','bassine','lavadora','lavar','barreno','kufua','beseni','mashine'],
    'koken'        => ['koken','koker','alleskoker','rijstkoker','premium','start','beschermer','cook','cooker','rice','cuire','cuisiner','cocinar','kupika','wali'],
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
    'leeftijd'     => ['leeftijd','jaar','oud','kind','kinderen','age','old','child','children','age','enfant','edad','nino','umri','mtoto','watoto']
  ];
}

function ak_zuinig_tokens($tekst) {
  $p = ak_plat($tekst);
  $woorden = preg_split('/\s+/u', trim($p), -1, PREG_SPLIT_NO_EMPTY);
  $syn = ak_zuinig_synoniemen();
  $set = [];
  foreach ($woorden as $w) {
    if (strlen($w) < 2) continue;
    $set[$w] = true;
    foreach ($syn as $kern => $lijst) {
      foreach ($lijst as $term) {
        if ($w === $term || (strlen($term) >= 4 && strpos($w, $term) === 0)) {
          $set[$kern] = true;
          foreach ($lijst as $t2) $set[$t2] = true;
          break;
        }
      }
    }
  }
  return array_keys($set);
}

/* Bouwt een zuinige kennis-string: altijd kernfeiten + hooguit 8 best passende stukken (~20.000 tekens). */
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
  $tokens = ak_zuinig_tokens($zoekTekst);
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

  foreach ($kandidaten as &$c) {
    $titelPlat = ' ' . ak_plat($c['titel']) . ' ';
    $tekstPlat = ' ' . ak_plat($c['tekst']) . ' ';
    $score = 0;
    foreach ($tokens as $tok) {
      if (strpos($titelPlat, ' ' . $tok) !== false) $score += 5;
      elseif (strpos($tekstPlat, ' ' . $tok) !== false) $score += 1;
    }
    $c['score'] = $score;
  }
  unset($c);

  usort($kandidaten, function ($a, $b) { return $b['score'] <=> $a['score']; });

  // Vast deel vooraan (altijd identiek voor prompt caching): kernfeiten + steden/bedragen
  $vast = ak_kennis_kern($doelLabel) . "\n" . ak_kennis_steden_blok($doelLabel === 'publiek');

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

  // Hooguit 8 best passende stukken, tot ~20.000 tekens totaal
  $gekozen = [];
  $totaalLen = strlen($vast);
  $maxLen = 20000;
  foreach ($kandidaten as $c) {
    if (count($gekozen) >= 8) break;
    if ($c['score'] <= 0 && count($gekozen) >= 3) break;
    $stuk = $c['tekst'];
    if ($totaalLen + strlen($stuk) > $maxLen && count($gekozen) >= 2) {
      $rest = $maxLen - $totaalLen;
      if ($rest < 600) break;
      $stuk = substr($stuk, 0, $rest);
    }
    $gekozen[] = $stuk;
    $totaalLen += strlen($stuk) + 2;
  }

  return $vast . "\n\nPASSENDE STUKKEN KENNIS\n" . implode("\n\n", $gekozen);
}

/* 30 vaste antwoorden zonder AI. Alleen als de vraag duidelijk en kort past; bij twijfel null (naar AI). */
function ak_vast_antwoord($vraag, $L, $coach = 'ama') {
  $q = trim(ak_plat($vraag));
  if ($q === '' || strlen($q) > 120) return null;
  // Bij samengestelde vragen met 'en' of twee vraagtekens: naar de AI
  if (substr_count($vraag, '?') > 1) return null;
  $L = in_array($L, ['nl','en','fr','es','sw'], true) ? $L : 'en';

  $huur = ak_huurprijs();
  $was = ak_washuur();

  $regels = [
    // 1. Wasmachine prijs / per maand
    ['~^(?:wat kost|hoeveel kost|prijs|how much|what does|cost|combien|prix|cuanto|precio|bei ya|gharama).*(?:wasmachine|wassen|washing machine|machine a laver|lavadora|mashine ya kufulia)~u', [
      'nl' => "Je huurt de wasmachine niet per maand en we moeten hem nog bouwen. Je betaalt achteraf per teil. Schatting: $was",
      'en' => "You do not rent the washing machine per month and we still need to build it. You pay afterwards per tub. Estimate: $was",
      'fr' => "Tu ne loues pas la machine à laver au mois et nous devons encore la construire. Tu paies après usage par bassine. Estimation : $was",
      'es' => "No alquilas la lavadora por mes y aún tenemos que construirla. Pagas después por barreño. Estimación: $was",
      'sw' => "Hukodishi mashine ya kufulia kwa mwezi na bado tunahitaji kuijenga. Unalipa baadaye kwa beseni. Makadirio: $was"
    ]],
    // 2. Huurprijs algemeen (zonder wasmachine)
    ['~^(?:hoeveel kost het huren|wat kost huren|wat kost het huren|wat kost een abonnement|how much does renting cost|what does renting cost|combien coute la location|cuanto cuesta alquilar|kukodisha ni bei gani)\??$~u', [
      'nl' => "Voor de Alles-Koker is dit een schatting per week (stroom komt er nog bij): $huur Voor de wasmachine (nog te bouwen) betaal je per teil: $was",
      'en' => "For the All-Cooker this is a weekly estimate (electricity is extra): $huur For the washing machine (still to be built) you pay per tub: $was",
      'fr' => "Pour l’All-Cooker, voici une estimation par semaine (électricité en plus) : $huur Pour la machine à laver (à construire), tu paies par bassine : $was",
      'es' => "Para el All-Cooker es una estimación semanal (la electricidad va aparte): $huur Para la lavadora (aún por construir) pagas por barreño: $was",
      'sw' => "Kwa All-Cooker haya ni makadirio ya wiki (umeme ni ziada): $huur Kwa mashine ya kufulia (bado kujengwa) unalipa kwa beseni: $was"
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
    ['~^(?:kan ik.*kopen|is het te koop|kopen of huren|can i buy|is it for sale|buy or rent|puis je acheter|puedo comprar|naweza kununua)\??$~u', [
      'nl' => "Wij verhuren alleen. Je koopt geen machine en gaat geen schuld aan. Onderhoud en reparatie zitten in de huur.",
      'en' => "We only rent out. You do not buy a machine and take on no debt. Maintenance and repairs are included in the rent.",
      'fr' => "Nous louons seulement. Tu n’achètes pas de machine et tu ne prends aucune dette. L’entretien et les réparations sont compris.",
      'es' => "Solo alquilamos. No compras la máquina ni adquieres deudas. El mantenimiento y las reparaciones están incluidos.",
      'sw' => "Tunakodisha tu. Hununui mashine na huchukui deni. Matengenezo na ukarabati vimo ndani ya kodi."
    ]],
    // 5. PayGo / betaal wat je gebruikt
    ['~^(?:is dit paygo|waarom geen paygo|waarom zeggen jullie niet paygo|do you use paygo|is this pay as you go|why not paygo|pourquoi pas paygo|por que no paygo|kwa nini si paygo)\??$~u', [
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
    // 9. Onderhoud / kapot
    ['~^(?:wat als.*kapot|wie betaalt reparatie|zit onderhoud erin|what if.*breaks|is maintenance included|et si.*casse|y si se rompe|ikiwa itaharibika)\??$~u', [
      'nl' => "Onderhoud en reparatie zitten in de huur inbegrepen. Lokale bouwers kunnen onderdelen snel vervangen.",
      'en' => "Maintenance and repairs are included in the rent. Local builders can replace parts quickly.",
      'fr' => "L’entretien et les réparations sont compris dans la location. Des constructeurs locaux peuvent remplacer les pièces rapidement.",
      'es' => "El mantenimiento y las reparaciones están incluidos en el alquiler. Constructores locales pueden cambiar piezas rápido.",
      'sw' => "Matengenezo na ukarabati vimo ndani ya kodi. Mafundi wa karibu wanaweza kubadilisha vipuri haraka."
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
    // 15. Hoe werkt de wasmachine
    ['~^(?:hoe werkt de wasmachine|how does the washing machine work|comment marche la machine a laver|como funciona la lavadora|mashine ya kufulia inafanyaje kazi)\??$~u', [
      'nl' => "We moeten de wasmachine nog bouwen. Eerst proberen we de Natte Kleding Pers uit. In het ontwerp draait een ton van 120 liter in een laag gelast frame op één 24V-motor met zonnepaneel, en betaal je per teil (schatting).",
      'en' => "We still need to build the washing machine. First we try the Wet Clothes Press. In the design, a 120-litre drum turns in a low welded frame on one 24V motor with a solar panel, and you pay per tub (estimate).",
      'fr' => "Nous devons encore construire la machine à laver. Nous essayons d’abord la presse à linge. Dans le modèle, un tambour de 120 L tourne sur un moteur 24V avec panneau solaire, et tu paies par bassine (estimation).",
      'es' => "Aún tenemos que construir la lavadora. Primero probamos la prensa de ropa mojada. En el diseño, un tambor de 120 L gira con un motor de 24V y panel solar, y pagas por barreño (estimación).",
      'sw' => "Bado tunahitaji kujenga mashine ya kufulia. Kwanza tunajaribu kifaa cha kukamua nguo. Katika muundo, pipa la lita 120 linazunguka kwa motor ya 24V na paneli ya jua, na unalipa kwa beseni (makadirio)."
    ]],
    // 16. Natte Kleding Pers
    ['~^(?:wat is de natte kleding pers|what is the wet clothes press|c est quoi la presse a linge|que es la prensa de ropa|kifaa cha kukamua nguo ni nini)\??$~u', [
      'nl' => "De Natte Kleding Pers perst water uit natte kleding met de hand, zonder stroom. We moeten hem nog bouwen en testen voordat we de wasmachine bouwen.",
      'en' => "The Wet Clothes Press presses water out of wet clothes by hand, without electricity. We still need to build and test it before building the washing machine.",
      'fr' => "La presse à linge humide presse l’eau hors du linge à la main, sans électricité. Nous devons encore la construire et la tester avant la machine à laver.",
      'es' => "La prensa de ropa mojada exprime el agua de la ropa a mano, sin electricidad. Aún debemos construirla y probarla antes de la lavadora.",
      'sw' => "Kifaa cha kukamua nguo hukamua maji kutoka kwenye nguo kwa mkono, bila umeme. Bado tunahitaji kukijenga na kukijaribu kabla ya mashine ya kufulia."
    ]],
    // 17. Solar Naai-Hub status
    ['~^(?:wat is de solar naai hub|what is the solar sewing hub|c est quoi le hub couture|que es el hub de costura|kituo cha ushonaji ni nini)\??$~u', [
      'nl' => "De Solar Naai-Hub is een ontwerp (nog niet gebouwd): één gedeeld zonnepaneel en accu met 4 eigen 24V-aansluitingen voor 4 kleermakers.",
      'en' => "The Solar Sewing Hub is a design (not built yet): one shared solar panel and battery with 4 separate 24V sockets for 4 tailors.",
      'fr' => "Le Hub Couture Solaire est un modèle (pas encore construit) : un panneau solaire et une batterie partagés avec 4 prises 24V pour 4 tailleurs.",
      'es' => "El Hub de Costura Solar es un diseño (aún no construido): un panel solar y batería compartidos con 4 tomas de 24V para 4 sastres.",
      'sw' => "Kituo cha Ushonaji cha Jua ni muundo (bado hakijajengwa): paneli moja ya jua na betri yenye soketi 4 za 24V kwa mafundi 4."
    ]],
    // 18. Strijkijzer op Naai-Hub
    ['~^(?:kan een strijkijzer op de naai hub|can i plug in an iron|puis je brancher un fer|puedo conectar una plancha|naweza kuchomeka pasi)\??$~u', [
      'nl' => "Nee, een gewoon elektrisch strijkijzer (230V) gebruikt te veel stroom. Het ontwerp is 24V voor naaien, een werklamp en telefoon laden.",
      'en' => "No, an ordinary electric iron (230V) uses too much power. The design is 24V for sewing, a work lamp and phone charging.",
      'fr' => "Non, un fer à repasser électrique ordinaire (230V) consomme trop. Le modèle est en 24V pour coudre, une lampe et charger un téléphone.",
      'es' => "No, una plancha eléctrica normal (230V) usa demasiada corriente. El diseño es de 24V para coser, una lámpara y cargar el teléfono.",
      'sw' => "Hapana, pasi ya kawaida ya umeme (230V) inatumia umeme mwingi sana. Muundo ni 24V kwa kushona, taa na kuchaji simu."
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
    // 22. Stopcontact zonder aarde
    ['~^(?:mijn stopcontact heeft geen aarde|geen aarde|no earth|no ground|pas de terre|sin tierra|hakuna earth)\??$~u', [
      'nl' => "Een elektricien kijkt het stopcontact eerst na. Is er geen aarde, dan werkt een aardlekstekker ook, maar je kunt eerst een korte schok voelen. Is aarde verplicht, dan eerst aarde.",
      'en' => "An electrician checks the socket first. Without earth, an RCD plug also works, though you can feel a brief shock first. If earth is required, earth comes first.",
      'fr' => "Un électricien vérifie d’abord la prise. Sans terre, une prise différentielle fonctionne aussi, mais on peut sentir une brève secousse. Si la terre est obligatoire, on l’installe d’abord.",
      'es' => "Un electricista revisa primero el enchufe. Sin tierra, un enchufe diferencial también funciona, aunque puedes sentir una descarga breve. Si la tierra es obligatoria, va primero.",
      'sw' => "Fundi umeme anakagua soketi kwanza. Bila earth, plagi ya RCD pia inafanya kazi, lakini unaweza kuhisi mshtuko mfupi kwanza. Ikiwa earth inahitajika, iwekwe kwanza."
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
    // 25. Start-up beginnen
    ['~^(?:kan ik een start up beginnen|kan ik zelf beginnen|can i start a startup|puis je lancer une startup|puedo empezar un negocio|naweza kuanza biashara)\??$~u', [
      'nl' => "Dat is ons doel, maar het kan nu nog niet. Eerst moet een machine laten zien dat hij goed werkt. Je kunt nu wel beginnen met betaalde taken vanaf 18 jaar.",
      'en' => "That is our goal, but not yet. First a machine must prove it works well. You can start with paid tasks now from age 18.",
      'fr' => "C’est notre objectif, mais pas encore. Une machine doit d’abord prouver qu’elle fonctionne bien. Tu peux déjà commencer par des tâches rémunérées dès 18 ans.",
      'es' => "Ese es nuestro objetivo, pero aún no. Primero una máquina debe demostrar que funciona bien. Ya puedes empezar con tareas pagadas desde los 18 años.",
      'sw' => "Hilo ni lengo letu, lakini bado. Kwanza mashine ithibitishe inafanya kazi vizuri. Unaweza kuanza na kazi zenye malipo sasa kuanzia miaka 18."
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
    // 28. ZonTap en ZonKist
    ['~^(?:wat is de zontap|wat is de zonkist|what is suntap|what is sun cooker|c est quoi suntap|que es suntap)\??$~u', [
      'nl' => "De ZonTap (heet water uit een kraan) en ZonKist (koken in een warme kist) zijn ontwerpen op zonnestroom. We moeten ze nog bouwen.",
      'en' => "The SunTap (hot water from a tap) and Sun-Cooker (cooking in an insulated box) are solar designs. We still need to build them.",
      'fr' => "Le SunTap (eau chaude au robinet) et le Sun-Cooker (cuisson en boîte isolée) sont des modèles solaires. Nous devons encore les construire.",
      'es' => "El SunTap (agua caliente de grifo) y el Sun-Cooker (cocinar en caja térmica) son diseños solares. Aún debemos construirlos.",
      'sw' => "SunTap (maji ya moto kutoka bombani) na Sun-Cooker (kupika kwenye sanduku la joto) ni miundo ya jua. Bado tunahitaji kuijenga."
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
