<?php
/* Zuri: vaste taakvragen (zonder AI, NL en EN) en teller voor niet-begrepen vragen (opdracht 91).
 * - Gebruikt alleen feiten die al op de site, in kennis/ en in steden.js staan.
 * - Gevaar gaat altijd voor (ak_veilig.php in zuri.php).
 * - Regel van de hele zin: alleen herkennen als alle woorden bij het onderwerp passen.
 * - Bewaart nooit tekst van de persoon, alleen tellingen per taak en soort.
 */
if (isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) { http_response_code(404); exit; }

function zuri_eerste_open_stap($mens, $L) {
  $taak = (string)($mens['taak'] ?? '');
  $meta = zuri_taken_meta();
  if ($taak === '' || !isset($meta[$taak])) return ['index' => -1, 'tekst' => '', 'klaar' => false];
  $stappen = $meta[$taak]['stappen'][$L];
  $gedaan = isset($mens['stappen']) && is_array($mens['stappen']) ? array_map('intval', $mens['stappen']) : [];
  foreach ($stappen as $i => $label) {
    if (!in_array($i, $gedaan, true)) return ['index' => $i, 'tekst' => $label, 'klaar' => false];
  }
  return ['index' => count($stappen), 'tekst' => '', 'klaar' => true];
}

function zuri_herken_taakvraag($tekst) {
  $s = strtolower(trim((string)$tekst));
  if ($s === '') return '';
  $s = str_replace(["'", "\u{2019}", "\u{2018}"], '', $s);
  $s = (string)preg_replace('/[^a-z0-9\s]+/u', ' ', $s);
  $s = (string)preg_replace('/([a-z])\1{2,}/', '$1$1', $s);
  $s = trim((string)preg_replace('/\s+/', ' ', $s));
  if ($s === '') return '';
  $woorden = explode(' ', $s);
  if (count($woorden) > 14) return '';

  $groet = ['hoi', 'hoii', 'hi', 'hii', 'hey', 'heyy', 'hee', 'hallo', 'halo', 'dag', 'goedemorgen', 'goedemiddag', 'goedenavond', 'hello', 'good', 'morning', 'afternoon', 'evening'];
  $vul = ['ik', 'je', 'jij', 'mij', 'me', 'mijn', 'mn', 'we', 'wij', 'u', 'uw', 'de', 'het', 'een', 'n', 'er', 'is', 'zijn', 'ben', 'heb', 'hebt', 'heeft', 'kan', 'mag', 'moet', 'wil', 'word', 'wordt', 'voor', 'van', 'op', 'in', 'met', 'aan', 'om', 'te', 'al', 'nog', 'nu', 'weer', 'ook', 'even', 'graag', 'alsjeblieft', 'aub', 'hoor', 'wel', 'echt', 'heel', 'erg', 'veel', 'zo', 'dit', 'dat', 'die', 'deze', 'wat', 'welke', 'hoe', 'wanneer', 'waar', 'en', 'of', 'maar', 'dan', 'bij', 'naar', 'uit', 'als', 'zuri', 'bot', 'john', 'vandaag', 'morgen', 'hier', 'daar', 'niet', 'geen', 'nog', 'eerst', 'alvast', 'eigenlijk', 'snel',
    'i', 'im', 'am', 'you', 'my', 'our', 'the', 'a', 'an', 'are', 'be', 'do', 'does', 'did', 'have', 'has', 'got', 'can', 'could', 'should', 'will', 'would', 'may', 'to', 'for', 'of', 'at', 'in', 'on', 'with', 'about', 'from', 'now', 'yet', 'still', 'already', 'please', 'pls', 'plz', 'very', 'much', 'lot', 'really', 'just', 'there', 'this', 'that', 'what', 'whats', 'which', 'how', 'when', 'where', 'and', 'or', 'but', 'if', 'so', 'not', 'no', 'dont', 'cant', 'wont', 'today', 'tomorrow', 'here', 'first', 'all', 'any', 'some', 'it', 'them', 'they', 'she', 'he'];
  $basis = array_merge($groet, $vul, ['taak', 'task', 'erf', 'binnenplaats', 'compound', 'atelier', 'naaiatelier', 'workshop', 'bezoek', 'bezoeken', 'visit', 'de', 'het']);

  // 1. Mag ik nu gaan / wanneer kan ik gaan / kan ik het erf bezoeken
  $gaanSet = array_flip(array_merge($basis, ['gaan', 'langskomen', 'langs', 'komen', 'starten', 'beginnen', 'vertrekken', 'afspraak', 'maken', 'go', 'going', 'leave', 'start', 'begin', 'come', 'appointment', 'now', 'direct', 'meteen', 'straks', 'uur', 'tijd']));
  if (preg_match('/\b(mag ik (?:nu |al |vandaag |morgen )?(?:gaan|langskomen|beginnen|het erf bezoeken)|kan ik (?:nu |al |vandaag |morgen )?(?:gaan|het erf bezoeken|langs|langskomen|beginnen)|wanneer (?:kan|mag) ik (?:gaan|langskomen|het erf bezoeken|beginnen)|can i (?:go|visit|start)|may i (?:go|visit|start)|when can i (?:go|visit|start))\b/', $s)
      && zuri_alle_woorden_ok($woorden, $gaanSet, ['bezoeken', 'afspraak', 'langskomen', 'appointment', 'compound'])) {
    return 'mag_gaan';
  }

  // 2. Waar moet ik heen / hoe vind ik een plek
  $waarSet = array_flip(array_merge($basis, ['heen', 'naartoe', 'adres', 'plek', 'plaats', 'locatie', 'vind', 'vinden', 'zoek', 'zoeken', 'kies', 'kiezen', 'passende', 'goede', 'stad', 'buurt', 'go', 'address', 'place', 'location', 'find', 'search', 'choose', 'suitable', 'good', 'city', 'area', 'shop']));
  if (preg_match('/\b(waar moet ik (?:heen|naartoe|zijn)|waar ga ik heen|hoe vind ik|waar vind ik|welke (?:plek|binnenplaats|erf|atelier)|where (?:do|should) i go|where is (?:the|it)|how do i find|which (?:compound|place|workshop))\b/', $s)
      && zuri_alle_woorden_ok($woorden, $waarSet, ['binnenplaats', 'locatie', 'compound', 'location', 'workshop'])) {
    return 'waar_plek';
  }

  // 3. Hoe lang duurt het / vergoeding / wanneer krijg ik die
  $tijdGeldSet = array_flip(array_merge($basis, ['lang', 'duurt', 'duur', 'tijd', 'minuten', 'uur', 'vergoeding', 'geld', 'betaald', 'betaling', 'uitbetaling', 'krijg', 'krijgen', 'ontvang', 'ontvangen', 'hoeveel', 'long', 'take', 'takes', 'time', 'minutes', 'hour', 'hours', 'fee', 'money', 'paid', 'payment', 'payout', 'compensation', 'get', 'receive']));
  if (preg_match('/\b(hoe lang|hoelang|hoeveel (?:tijd|minuten|uur|geld|vergoeding|krijg)|wat is mijn vergoeding|wanneer krijg ik|how long|how much (?:time|money|is the fee|do i get)|what is my fee|when do i get paid)\b/', $s)
      && zuri_alle_woorden_ok($woorden, $tijdGeldSet, ['vergoeding', 'betaling', 'minuten', 'compensation', 'payment', 'minutes'])) {
    return 'tijd_geld';
  }

  // 4. Wat neem ik mee / foto / mogen er mensen op
  $fotoSet = array_flip(array_merge($basis, ['neem', 'meenemen', 'mee', 'nodig', 'spullen', 'telefoon', 'phone', 'foto', 'fotos', 'photo', 'photos', 'picture', 'pictures', 'maak', 'maken', 'take', 'taking', 'mensen', 'people', 'kinderen', 'children', 'op', 'mogen', 'toestemming', 'permission', 'sturen', 'send', 'upload', 'uploaden', 'bring', 'need', 'carry', 'dak', 'roof', 'water', 'zon', 'sun']));
  if (preg_match('/\b(wat neem ik mee|wat moet ik meenemen|wat heb ik nodig|hoe maak ik (?:een )?foto|mogen er (?:mensen|kinderen) op|foto maken|foto sturen|what (?:do|should) i bring|what do i need|how (?:do i |to )?take (?:a )?(?:photo|picture)|can (?:people|children) be in (?:the )?(?:photo|picture)|where (?:do i |to )?(?:send|upload) (?:the )?(?:photo|picture))\b/', $s)
      && zuri_alle_woorden_ok($woorden, $fotoSet, ['meenemen', 'telefoon', 'toestemming', 'permission', 'picture', 'children'])) {
    return 'meenemen_foto';
  }

  // 5. Er is niemand / mama wil niet / ik kan vandaag niet / ik stop ermee
  $probSet = array_flip(array_merge($basis, ['niemand', 'thuis', 'aanwezig', 'mama', 'vrouw', 'vrouwen', 'eigenaar', 'wil', 'wilt', 'weigeren', 'weigert', 'nee', 'gezegd', 'zegt', 'dicht', 'gesloten', 'lukt', 'kan', 'stop', 'stoppen', 'ermee', 'pauze', 'later', 'ander', 'moment', 'nobody', 'no one', 'home', 'there', 'refuse', 'refuses', 'refused', 'closed', 'said', 'busy', 'quit', 'pause', 'later', 'another', 'day', 'time', 'unable']));
  if (preg_match('/\b(er is niemand|niemand thuis|mama wil niet|ze wil niet|zij wil niet|wil niet meedoen|zegt nee|ik kan vandaag niet|lukt vandaag niet|ik stop(?: ermee)?|wil stoppen|even pauze|nobody is (?:there|home)|no one is (?:there|home)|mama (?:does not|dont|wont|refuses)|she (?:said no|refuses)|i (?:cant|cannot) (?:do it )?today|i want to stop|i quit|stop the task)\b/', $s)
      && zuri_alle_woorden_ok($woorden, $probSet, ['niemand', 'aanwezig', 'stoppen', 'eigenaar', 'nobody', 'refuses', 'another'])) {
    return 'probleem_stop';
  }

  // 6. Kan ik iemand meenemen / is het veilig
  $veiligSet = array_flip(array_merge($basis, ['iemand', 'vriend', 'vriendin', 'collega', 'broer', 'zus', 'samen', 'alleen', 'meenemen', 'mee', 'veilig', 'veiligheid', 'dak', 'klimmen', 'someone', 'somebody', 'friend', 'colleague', 'together', 'alone', 'bring', 'safe', 'safety', 'roof', 'climb']));
  if (preg_match('/\b(kan ik iemand meenemen|mag ik iemand meenemen|mag (?:een )?(?:vriend|vriendin|collega|iemand) mee|is het veilig|moet ik alleen|can i bring (?:someone|somebody|a friend)|may i bring (?:someone|somebody|a friend)|is it safe|do i go alone)\b/', $s)
      && zuri_alle_woorden_ok($woorden, $veiligSet, ['meenemen', 'veiligheid', 'vriendin', 'someone', 'somebody', 'together'])) {
    return 'meenemen_veilig';
  }

  // 7. Ik ben klaar met stap 1 / ik heb het verstuurd
  $klaarSet = array_flip(array_merge($basis, ['klaar', 'gedaan', 'af', 'afgerond', 'verstuurd', 'gestuurd', 'ingevuld', 'opgestuurd', 'stap', 'stappen', 'vragenlijst', 'formulier', '1', '2', '3', '4', 'done', 'finished', 'completed', 'sent', 'submitted', 'filled', 'step', 'steps', 'questionnaire', 'form']));
  if (preg_match('/\b(klaar met stap|stap [1-4] (?:is )?(?:klaar|gedaan|af)|ik heb (?:het |de vragenlijst |alles )?(?:verstuurd|gestuurd|ingevuld|opgestuurd)|done with step|step [1-4] (?:is )?(?:done|finished)|i (?:have )?(?:sent|submitted|filled) (?:it|the questionnaire|the form))\b/', $s)
      && zuri_alle_woorden_ok($woorden, $klaarSet, ['verstuurd', 'ingevuld', 'vragenlijst', 'submitted', 'finished', 'questionnaire'])) {
    return 'klaar_verstuurd';
  }

  // 8. Wat moet ik doen / wat is de volgende stap
  $doenSet = array_flip(array_merge($basis, ['doen', 'volgende', 'volgend', 'stap', 'stappen', 'uitleg', 'hoe', 'werkt', 'begin', 'beginnen', 'do', 'next', 'step', 'steps', 'explain', 'works', 'start']));
  if (preg_match('/\b(wat moet ik (?:nu )?doen|wat is de volgende stap|wat is mijn volgende stap|hoe werkt deze taak|what (?:do|should) i do|what is (?:the|my) next step|how does this task work)\b/', $s)
      && zuri_alle_woorden_ok($woorden, $doenSet, ['volgende', 'stappen', 'beginnen', 'explain'])) {
    return 'volgende_stap';
  }

  return '';
}

function zuri_taakvraag_antwoord($soort, $mens, $geheim) {
  $L = bot_mensen_taal_ok($mens['taal'] ?? 'en');
  $K = zuri_teksten()[$L]['knop'];
  $taak = (string)($mens['taak'] ?? '');
  $stad = (string)($mens['stad'] ?? 'kumasi');
  $meta = zuri_taken_meta();

  if ($taak === '' || !isset($meta[$taak])) {
    return [
      'tekst' => zuri_t($L, 'geen_taak'),
      'markup' => zuri_met_gevaar_knop(zuri_hoofdknoppen($mens), $L)
    ];
  }

  $isLang = strpos($taak, 'LANG-') === 0;
  $open = zuri_eerste_open_stap($mens, $L);
  $openUrl = zuri_taak_url($L, $stad, $taak);

  if ($soort === 'mag_gaan' || $soort === 'volgende_stap') {
    if ($open['klaar']) {
      $tekst = $L === 'nl'
        ? 'Alle stappen van je taak staan al aangevinkt. Mooi werk. John bekijkt je resultaat.'
        : 'All steps of your task are already checked off. Well done. John will review your result.';
    } else {
      $extra = '';
      if ($taak === 'DC-T2' && $open['index'] === 0) {
        $extra = $L === 'nl'
          ? ' Vraag de mama eerst of je mag komen kijken.'
          : ' First ask the mama if you may come and look.';
      }
      $tekst = $L === 'nl'
        ? 'Begin met je eerstvolgende open stap: ' . $open['tekst'] . '.' . $extra . "\n\nOpen de vragenlijst op de website en vink elke stap af als je klaar bent."
        : 'Start with your next open step: ' . $open['tekst'] . '.' . $extra . "\n\nOpen the questionnaire on the website and check off each step when you are done.";
    }
    return [
      'tekst' => $tekst,
      'markup' => ['inline_keyboard' => [
        [['text' => $K['open'], 'url' => $openUrl], ['text' => $K['vink'], 'callback_data' => 'z:vink']],
        [['text' => $K['gevaar'], 'callback_data' => 'z:gevaar']]
      ]]
    ];
  }

  if ($soort === 'waar_plek') {
    if ($taak === 'DC-T0') {
      $tekst = $L === 'nl'
        ? 'Zoek een binnenplaats waar vrouwen kleren wassen voor klanten. Begin bij een wasvrouw en vraag waar zij wast en waar zij water haalt. Kijk naar water, wasvrouwen, een mama met een familielid en wie de eigenaar is.'
        : 'Find a compound where women wash clothes for customers. Start with a washerwoman and ask where she washes and gets water. Look at water, washerwomen, a mama with a family member and who the owner is.';
    } elseif ($taak === 'DC-T0b') {
      $tekst = $L === 'nl'
        ? 'Zoek een naai-atelier in jouw stad en vraag eerst toestemming om een paar vragen te stellen. Open daarna de vragenlijst op de website.'
        : 'Find a sewing workshop in your city and ask permission first to ask a few questions. Then open the questionnaire on the website.';
    } elseif ($taak === 'DC-T2') {
      $tekst = $L === 'nl'
        ? 'Ga alleen naar een binnenplaats waarvan de website zegt dat jouw tip past. Maak eerst een afspraak met de mama voordat je langsgaat.'
        : 'Only visit a compound that the website says fits your tip. Make an appointment with the mama before you go.';
    } else {
      $tekst = $L === 'nl'
        ? 'Voor deze taaltaak hoef je nergens heen. Open de taak op de website en vul je antwoorden daar in.'
        : 'You do not need to go anywhere for this language task. Open the task on the website and fill in your answers there.';
    }
    return [
      'tekst' => $tekst,
      'markup' => ['inline_keyboard' => [
        [['text' => $K['open'], 'url' => $openUrl], ['text' => $K['taak'], 'callback_data' => 'z:taak']],
        [['text' => $K['gevaar'], 'callback_data' => 'z:gevaar']]
      ]]
    ];
  }

  if ($soort === 'tijd_geld') {
    $info = bot_taak_info($stad, $taak);
    $min = $info ? $info['minuten_tekst'] : '-';
    $bedrag = $info ? $info['bedrag_tekst'] : '-';
    $tekst = $L === 'nl'
      ? "Tijd (schatting): ca. {$min} minuten.\nVergoeding: {$bedrag}.\n\nJohn kijkt je taak eerst na. Daarna regelt hij de vergoeding. Heb je een vraag over je vergoeding? Schrijf John."
      : "Time (estimate): about {$min} minutes.\nFee: {$bedrag}.\n\nJohn reviews your task first. After that he arranges the fee. Do you have a question about your fee? Write to John.";
    return [
      'tekst' => $tekst,
      'markup' => ['inline_keyboard' => [
        [['text' => $K['john'], 'url' => ZURI_JOHN_URL]],
        [['text' => $K['gevaar'], 'callback_data' => 'z:gevaar']]
      ]]
    ];
  }

  if ($soort === 'meenemen_foto') {
    if ($isLang) {
      $tekst = $L === 'nl'
        ? 'Je hebt alleen je telefoon met internet nodig om de taak op de website in te vullen. Voor deze taak hoef je geen foto te maken.'
        : 'You only need your phone with internet to fill in the task on the website. You do not need to take a photo for this task.';
    } elseif ($taak === 'DC-T2') {
      $tekst = $L === 'nl'
        ? 'Neem je opgeladen telefoon mee voor de vragenlijst en 1 foto. Ga met je rug naar de zon staan en laat grond, dak en water zien. Mensen mogen alleen op de foto als zij eerst ja zeggen, liever geen kinderen. Zeg dat we de foto niet publiceren. Zet de foto op de website, niet in deze chat.'
        : 'Bring your charged phone for the questionnaire and 1 photo. Stand with your back to the sun and show ground, roof and water. People may only be in the photo if they say yes first, rather no children. Tell them we do not publish the photo. Upload the photo on the website, not in this chat.';
    } else {
      $tekst = $L === 'nl'
        ? 'Neem je opgeladen telefoon mee om de vragenlijst op de website in te vullen. Maak je een foto? Vraag eerst toestemming, liever geen kinderen, en zet hem alleen op de website.'
        : 'Bring your charged phone to fill in the questionnaire on the website. Taking a photo? Ask permission first, rather no children, and upload it only on the website.';
    }
    return [
      'tekst' => $tekst,
      'markup' => ['inline_keyboard' => [
        [['text' => $K['open'], 'url' => $openUrl]],
        [['text' => $K['gevaar'], 'callback_data' => 'z:gevaar']]
      ]]
    ];
  }

  if ($soort === 'probleem_stop') {
    $tekst = $L === 'nl'
      ? 'Dat geeft niet. Je doet dit op je eigen tempo, er is geen haast. Wil de mama niet of is er niemand? Bedank vriendelijk en ga weg, of probeer een ander moment. Wil je even geen berichten? Tik op Pauze. Wil je stoppen? Schrijf John.'
      : 'That is fine. Take your time, there is no rush. Does the mama say no or is nobody there? Thank them politely and leave, or try another time. Want no messages for now? Tap Pause. Want to stop? Write to John.';
    return [
      'tekst' => $tekst,
      'markup' => ['inline_keyboard' => [
        [['text' => $K['pauze'], 'callback_data' => 'z:pauze'], ['text' => $K['john'], 'url' => ZURI_JOHN_URL]],
        [['text' => $K['gevaar'], 'callback_data' => 'z:gevaar']]
      ]]
    ];
  }

  if ($soort === 'meenemen_veilig') {
    $tekst = $L === 'nl'
      ? 'Je mag alleen gaan of met zijn tweeën. De tweede krijgt alleen een vergoeding als dat echt nodig is, en John beslist dat vooraf. In een wijk die onveilig is, ga je niet. Voel je je niet veilig? Stop meteen en ga weg. Klim niet op het dak en praat alleen met mensen van 18 jaar of ouder.'
      : 'You may go alone or as a pair. The second person only gets a fee if that is really needed, and John decides that in advance. Do not go into a neighbourhood that is unsafe. Do you not feel safe? Stop right away and leave. Do not climb on the roof and only talk with people aged 18 or older.';
    return [
      'tekst' => $tekst,
      'markup' => ['inline_keyboard' => [
        [['text' => $K['john'], 'url' => ZURI_JOHN_URL]],
        [['text' => $K['gevaar'], 'callback_data' => 'z:gevaar']]
      ]]
    ];
  }

  if ($soort === 'foto_privacy') {
    $tekst = $L === 'nl'
      ? 'De foto komt niet openbaar op internet. Stuur hem alleen via de taak op onze website, niet in deze chat. Mensen mogen alleen op de foto als zij eerst ja zeggen. Liever geen kinderen op de foto.'
      : 'The photo will not be public on the internet. Send it only through the task on our website, not in this chat. People may only be in the photo if they say yes first. Preferably no children in the photo.';
    return [
      'tekst' => $tekst,
      'markup' => ['inline_keyboard' => [
        [['text' => $K['open'], 'url' => $openUrl]],
        [['text' => $K['gevaar'], 'callback_data' => 'z:gevaar']]
      ]]
    ];
  }

  if ($soort === 'vragenlijst_link') {
    $tekst = $L === 'nl'
      ? 'Open de vragenlijst op de website met de knop hieronder. Vul daar je antwoorden in en verstuur ze op de website.'
      : 'Open the questionnaire on the website using the button below. Fill in your answers there and send them on the website.';
    return [
      'tekst' => $tekst,
      'markup' => ['inline_keyboard' => [
        [['text' => $K['open'], 'url' => $openUrl], ['text' => $K['taak'], 'callback_data' => 'z:taak']],
        [['text' => $K['gevaar'], 'callback_data' => 'z:gevaar']]
      ]]
    ];
  }

  if ($soort === 'gegevens_wissen') {
    $tekst = $L === 'nl'
      ? 'Wil je dat Zuri jouw gegevens meteen wist? Tik op Hulp en daarna op Wis mijn gegevens. Je kunt daarna alleen terug met een nieuwe uitnodiging van John.'
      : 'Want Zuri to delete your data right away? Tap Help and then Delete my data. After that you will need a new invitation from John to return.';
    return [
      'tekst' => $tekst,
      'markup' => ['inline_keyboard' => [
        [['text' => $K['hulp'], 'callback_data' => 'z:hulp']],
        [['text' => $K['gevaar'], 'callback_data' => 'z:gevaar']]
      ]]
    ];
  }

  // klaar_verstuurd
  $tekst = $L === 'nl'
    ? 'Mooi werk. Tik hieronder op Afvinken om je stap af te vinken. Heb je de vragenlijst op de website verstuurd? John bekijkt je resultaat.'
    : 'Well done. Tap Check off below to check off your step. Did you send the questionnaire on the website? John will review your result.';
  return [
    'tekst' => $tekst,
    'markup' => ['inline_keyboard' => [
      [['text' => $K['vink'], 'callback_data' => 'z:vink'], ['text' => $K['taak'], 'callback_data' => 'z:taak']],
      [['text' => $K['gevaar'], 'callback_data' => 'z:gevaar']]
    ]]
  ];
}

function zuri_onbekend_soort($ruw) {
  $s = trim((string)$ruw);
  if ($s === '') return 'foto_of_bijlage';
  if (strpos($s, '?') !== false || preg_match('/\b(wat|wie|waar|wanneer|waarom|hoe|kan|mag|moet|what|who|where|when|why|how|can|may|should)\b/i', $s)) {
    return 'vraag';
  }
  $woorden = preg_split('/\s+/u', $s) ?: [];
  if (count($woorden) <= 2) return 'kort';
  return 'overig';
}

function zuri_registreer_onbekend($chat, $taak, $soort) {
  $taakSleutel = $taak !== '' ? (string)$taak : 'geen_taak';
  $soortSleutel = in_array($soort, ['vraag', 'foto_of_bijlage', 'kort', 'overig'], true) ? $soort : 'overig';
  $reeks = 1;
  bot_bestand(ZURI_STAAT, function (&$G) use ($chat, $taakSleutel, $soortSleutel, &$reeks) {
    if (!isset($G['onbekend_reeks']) || !is_array($G['onbekend_reeks'])) $G['onbekend_reeks'] = [];
    $reeks = (int)($G['onbekend_reeks'][$chat] ?? 0) + 1;
    $G['onbekend_reeks'][$chat] = $reeks;
    if (!isset($G['onbekend_tellers']) || !is_array($G['onbekend_tellers'])) $G['onbekend_tellers'] = [];
    if (!isset($G['onbekend_tellers'][$taakSleutel]) || !is_array($G['onbekend_tellers'][$taakSleutel])) {
      $G['onbekend_tellers'][$taakSleutel] = ['totaal' => 0, 'soort' => []];
    }
    $G['onbekend_tellers'][$taakSleutel]['totaal'] = (int)($G['onbekend_tellers'][$taakSleutel]['totaal'] ?? 0) + 1;
    $G['onbekend_tellers'][$taakSleutel]['soort'][$soortSleutel] = (int)($G['onbekend_tellers'][$taakSleutel]['soort'][$soortSleutel] ?? 0) + 1;
    return true;
  });
  return $reeks;
}

function zuri_reset_onbekend($chat) {
  bot_bestand(ZURI_STAAT, function (&$G) use ($chat) {
    if (isset($G['onbekend_reeks'][$chat]) && (int)$G['onbekend_reeks'][$chat] !== 0) {
      $G['onbekend_reeks'][$chat] = 0;
      return true;
    }
    return false;
  });
}

function zuri_onbekend_tellers() {
  $G = bot_lees(ZURI_STAAT);
  return is_array($G) && isset($G['onbekend_tellers']) && is_array($G['onbekend_tellers']) ? $G['onbekend_tellers'] : [];
}
