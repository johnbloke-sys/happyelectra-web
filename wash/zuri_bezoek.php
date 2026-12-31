<?php
/* Zuri proeftaak voor bezoekers zonder uitnodiging (opdracht 105, besluit John 30-12-2026).
 * - Standaard UIT (he_zuri.json -> bezoekers_aan = 0).
 * - Alleen vaste antwoorden (nooit AI). Gevaar en noodzinnen gaan altijd voor in zuri.php.
 * - Eerst leeftijdsvraag (18+). Bij nee: vriendelijk stoppen, niets bewaren.
 * - Bewaart alleen een onleesbare code (HMAC), taal en voortgang (stap 0..3), hooguit 30 dagen.
 * - Geen foto's, geen namen, geen adressen, geen herinneringen.
 * - Remmen: max 30 berichten per persoon per dag en max 500 berichten totaal per dag.
 */

const ZURI_BEZOEK_BESTAND = 'he_zuri_bezoek';
const ZURI_BEZOEK_DAG_MAX = 30;
const ZURI_BEZOEK_TOTAAL_DAG_MAX = 500;
const ZURI_BEZOEK_BEWAAR_DAGEN = 30;

function zuri_bezoekers_aan() {
  $s = zuri_stand();
  return !empty($s['bezoekers_aan']);
}

function zuri_bezoek_code($chat, $geheim = '') {
  $sleutel = $geheim !== '' ? $geheim : (string)(zuri_stand()['s'] ?? 'zuri-lokaal');
  return substr(hash_hmac('sha256', 'bezoek|' . (string)$chat, $sleutel), 0, 24);
}

function zuri_bezoek_dc_url($taal) {
  $L = bot_mensen_taal_ok($taal);
  return 'https://happyelectra.africa/?lang=' . rawurlencode($L) . '#i-am-data-collector';
}

function zuri_bezoek_film_url($taal) {
  $L = bot_mensen_taal_ok($taal);
  return 'https://happyelectra.africa/?lang=' . rawurlencode($L) . '#video';
}

function zuri_bezoek_teksten() {
  return [
    'nl' => [
      'vraag18' => "Welkom bij Zuri. Je kunt een korte proeftaak proberen in 3 stappen.\nDit is oefenen: je krijgt geen vergoeding en we beloven geen werk.\n\nBen je 18 jaar of ouder?",
      'nee18' => "Bedankt voor je interesse. Deze proeftaak is alleen voor volwassenen van 18 jaar of ouder. We bewaren niets van dit gesprek.",
      'stap1' => "Fijn dat je meedoet. Dit is oefenen: je krijgt geen vergoeding en we beloven geen werk.\nStuur geen foto's, namen of adressen.\n\nStap 1 van 3: bekijk onze korte film op happyelectra.africa. Tik daarna op Film bekeken.",
      'stap2' => "Stap 2 van 3: kies wat een goede binnenplaats is voor Happy Electra.",
      'stap2_a' => "Goede keuze. Een binnenplaats met veel gezinnen, zon en water in de buurt helpt het meest.",
      'stap2_b' => "Bijna. We zoeken juist een binnenplaats met veel gezinnen, zon en water in de buurt.",
      'stap3' => "Stap 3 van 3: wat vond je nog onduidelijk? Kies een knop hieronder (stuur geen naam, adres of foto).",
      'klaar' => "Bedankt voor het meedoen aan de proeftaak.\nEchte taken zijn alleen op uitnodiging. Wil je meer weten of je aanmelden? Gebruik de knop hieronder.",
      'geen_media' => "Stuur alsjeblieft geen foto's, namen of adressen. Gebruik de knoppen om verder te gaan.",
      'rem' => "Je hebt voor vandaag het maximum van 30 berichten voor de proeftaak bereikt. Probeer het morgen opnieuw.",
      'rem_dag' => "De proeftaak is vandaag heel druk geweest. Probeer het morgen opnieuw.",
      'knop' => [
        'ja18' => 'Ja, ik ben 18 of ouder',
        'nee18' => 'Nee, ik ben jonger dan 18',
        'film_link' => 'Bekijk de film',
        'film_klaar' => 'Film bekeken',
        'hof_a' => 'Veel gezinnen, zon en water',
        'hof_b' => 'Lege grond zonder water',
        'ond_geen' => 'Alles was duidelijk',
        'ond_film' => 'De film was onduidelijk',
        'ond_taak' => 'De proeftaak was onduidelijk',
        'dc_worden' => 'Data Collector worden'
      ]
    ],
    'en' => [
      'vraag18' => "Welcome to Zuri. You can try a short practice task in 3 steps.\nThis is practice: there is no payment and we do not promise work.\n\nAre you 18 years or older?",
      'nee18' => "Thank you for your interest. This practice task is only for adults aged 18 or older. We do not save anything from this chat.",
      'stap1' => "Glad you are trying this. This is practice: there is no payment and we do not promise work.\nDo not send photos, names or addresses.\n\nStep 1 of 3: watch our short film on happyelectra.africa. Then tap Film watched.",
      'stap2' => "Step 2 of 3: choose what makes a good courtyard for Happy Electra.",
      'stap2_a' => "Good choice. A courtyard with many families, sun and water nearby helps the most.",
      'stap2_b' => "Almost. We look for a courtyard with many families, sun and water nearby.",
      'stap3' => "Step 3 of 3: what was unclear? Choose a button below (do not send a name, address or photo).",
      'klaar' => "Thank you for trying the practice task.\nReal tasks are by invitation only. Want to learn more or apply? Use the button below.",
      'geen_media' => "Please do not send photos, names or addresses. Use the buttons to continue.",
      'rem' => "You have reached today's limit of 30 messages for the practice task. Please try again tomorrow.",
      'rem_dag' => "The practice task has reached today's limit. Please try again tomorrow.",
      'knop' => [
        'ja18' => 'Yes, I am 18 or older',
        'nee18' => 'No, I am under 18',
        'film_link' => 'Watch the film',
        'film_klaar' => 'Film watched',
        'hof_a' => 'Many families, sun and water',
        'hof_b' => 'Empty plot without water',
        'ond_geen' => 'Everything was clear',
        'ond_film' => 'The film was unclear',
        'ond_taak' => 'The practice task was unclear',
        'dc_worden' => 'Become a Data Collector'
      ]
    ],
    'fr' => [
      'vraag18' => "Bienvenue chez Zuri. Tu peux essayer une courte tâche d'essai en 3 étapes.\nC'est un exercice : il n'y a pas d'indemnité et nous ne promettons pas de travail.\n\nAs-tu 18 ans ou plus ?",
      'nee18' => "Merci pour ton intérêt. Cette tâche d'essai est réservée aux adultes de 18 ans ou plus. Nous ne gardons rien de cette discussion.",
      'stap1' => "Merci de participer. C'est un exercice : il n'y a pas d'indemnité et nous ne promettons pas de travail.\nN'envoie pas de photos, de noms ni d'adresses.\n\nÉtape 1 sur 3 : regarde notre court film sur happyelectra.africa, puis appuie sur Film vu.",
      'stap2' => "Étape 2 sur 3 : choisis ce qui fait une bonne cour pour Happy Electra.",
      'stap2_a' => "Bon choix. Une cour avec plusieurs familles, du soleil et de l'eau à proximité aide le plus.",
      'stap2_b' => "Presque. Nous cherchons une cour avec plusieurs familles, du soleil et de l'eau à proximité.",
      'stap3' => "Étape 3 sur 3 : qu'est-ce qui n'était pas clair ? Choisis un bouton ci-dessous (sans nom, adresse ni photo).",
      'klaar' => "Merci d'avoir fait la tâche d'essai.\nLes vraies tâches sont uniquement sur invitation. Tu veux en savoir plus ? Utilise le bouton ci-dessous.",
      'geen_media' => "Merci de ne pas envoyer de photos, noms ou adresses. Utilise les boutons pour continuer.",
      'rem' => "Tu as atteint la limite de 30 messages aujourd'hui pour la tâche d'essai. Réessaie demain.",
      'rem_dag' => "La tâche d'essai a atteint sa limite du jour. Réessaie demain.",
      'knop' => [
        'ja18' => "Oui, j'ai 18 ans ou plus",
        'nee18' => "Non, j'ai moins de 18 ans",
        'film_link' => 'Regarder le film',
        'film_klaar' => 'Film vu',
        'hof_a' => 'Familles, soleil et eau',
        'hof_b' => 'Terrain vide sans eau',
        'ond_geen' => 'Tout était clair',
        'ond_film' => 'Le film était peu clair',
        'ond_taak' => 'La tâche était peu claire',
        'dc_worden' => 'Devenir Data Collector'
      ]
    ],
    'es' => [
      'vraag18' => "Bienvenido a Zuri. Puedes probar una tarea de práctica en 3 pasos.\nEs una práctica: no hay compensación y no prometemos trabajo.\n\n¿Tienes 18 años o más?",
      'nee18' => "Gracias por tu interés. Esta tarea de práctica es solo para mayores de 18 años. No guardamos nada de este chat.",
      'stap1' => "Gracias por probarlo. Es una práctica: no hay compensación y no prometemos trabajo.\nNo envíes fotos, nombres ni direcciones.\n\nPaso 1 de 3: mira nuestro video corto en happyelectra.africa y luego toca Video visto.",
      'stap2' => "Paso 2 de 3: elige qué hace un buen patio para Happy Electra.",
      'stap2_a' => "Buena elección. Un patio con varias familias, sol y agua cerca ayuda más.",
      'stap2_b' => "Casi. Buscamos un patio con varias familias, sol y agua cerca.",
      'stap3' => "Paso 3 de 3: ¿qué no quedó claro? Elige un botón abajo (no envíes nombre, dirección ni foto).",
      'klaar' => "Gracias por completar la tarea de práctica.\nLas tareas reales son solo por invitación. ¿Quieres saber más? Usa el botón de abajo.",
      'geen_media' => "Por favor no envíes fotos, nombres ni direcciones. Usa los botones para continuar.",
      'rem' => "Has alcanzado el límite de 30 mensajes hoy para la tarea de práctica. Inténtalo mañana.",
      'rem_dag' => "La tarea de práctica alcanzó el límite de hoy. Inténtalo mañana.",
      'knop' => [
        'ja18' => 'Sí, tengo 18 años o más',
        'nee18' => 'No, soy menor de 18',
        'film_link' => 'Ver el video',
        'film_klaar' => 'Video visto',
        'hof_a' => 'Familias, sol y agua',
        'hof_b' => 'Terreno vacío sin agua',
        'ond_geen' => 'Todo estuvo claro',
        'ond_film' => 'El video no quedó claro',
        'ond_taak' => 'La tarea no quedó clara',
        'dc_worden' => 'Ser Data Collector'
      ]
    ],
    'sw' => [
      'vraag18' => "Karibu Zuri. Unaweza kujaribu kazi fupi ya mazoezi kwa hatua 3.\nHii ni mazoezi: hakuna malipo na hatuahidi kazi.\n\nJe, una umri wa miaka 18 au zaidi?",
      'nee18' => "Asante kwa nia yako. Kazi hii ya mazoezi ni kwa watu wazima wa miaka 18 au zaidi pekee. Hatuhifadhi chochote cha mazungumzo haya.",
      'stap1' => "Asante kwa kushiriki. Hii ni mazoezi: hakuna malipo na hatuahidi kazi.\nUsitume picha, majina wala anwani.\n\nHatua 1 kati ya 3: tazama filamu yetu fupi kwenye happyelectra.africa, kisha gusa Filamu imetazamwa.",
      'stap2' => "Hatua 2 kati ya 3: chagua ni ua gani mzuri kwa Happy Electra.",
      'stap2_a' => "Chaguo zuri. Ua wenye familia nyingi, jua na maji karibu husaidia zaidi.",
      'stap2_b' => "Karibu. Tunatafuta ua wenye familia nyingi, jua na maji karibu.",
      'stap3' => "Hatua 3 kati ya 3: ni nini hakikuwa wazi? Chagua kitufe hapa chini (usitume jina, anwani wala picha).",
      'klaar' => "Asante kwa kukamilisha kazi ya mazoezi.\nKazi halisi ni kwa mwaliko pekee. Unataka kujua zaidi? Tumia kitufe hapa chini.",
      'geen_media' => "Tafadhali usitume picha, majina wala anwani. Tumia vitufe kuendelea.",
      'rem' => "Umefikia kikomo cha ujumbe 30 leo kwa kazi ya mazoezi. Jaribu tena kesho.",
      'rem_dag' => "Kazi ya mazoezi imefikia kikomo cha leo. Jaribu tena kesho.",
      'knop' => [
        'ja18' => 'Ndiyo, nina miaka 18+',
        'nee18' => 'Hapana, chini ya miaka 18',
        'film_link' => 'Tazama filamu',
        'film_klaar' => 'Filamu imetazamwa',
        'hof_a' => 'Familia nyingi, jua na maji',
        'hof_b' => 'Kiwanja tupu bila maji',
        'ond_geen' => 'Kila kitu kilikuwa wazi',
        'ond_film' => 'Filamu haikuwa wazi',
        'ond_taak' => 'Kazi haikuwa wazi',
        'dc_worden' => 'Kuwa Data Collector'
      ]
    ]
  ];
}

function zuri_bezoek_schoon(&$db, $nu) {
  $grens = $nu - (ZURI_BEZOEK_BEWAAR_DAGEN * 86400);
  if (!isset($db['bezoekers']) || !is_array($db['bezoekers'])) $db['bezoekers'] = [];
  foreach ($db['bezoekers'] as $code => $b) {
    if (!is_array($b) || (int)($b['laatst'] ?? 0) < $grens) {
      unset($db['bezoekers'][$code]);
    }
  }
}

/* Geeft alleen totalen terug voor de werkplaats, nooit personen of codes. */
function zuri_bezoek_totalen($nu = null) {
  $nu = $nu === null ? time() : (int)$nu;
  $vandaag = gmdate('Y-m-d', $nu);
  $db = bot_lees(ZURI_BEZOEK_BESTAND);
  if (!is_array($db)) $db = [];
  zuri_bezoek_schoon($db, $nu);
  $tot = isset($db['totalen']) && is_array($db['totalen']) ? $db['totalen'] : [];
  $dagN = (isset($db['dag']) && $db['dag'] === $vandaag) ? (int)($db['dag_n'] ?? 0) : 0;
  return [
    'actief_30d' => count($db['bezoekers']),
    'vandaag_berichten' => $dagN,
    'dag_max' => ZURI_BEZOEK_TOTAAL_DAG_MAX,
    'persoon_dag_max' => ZURI_BEZOEK_DAG_MAX,
    'gestart' => (int)($tot['gestart'] ?? 0),
    'stap2' => (int)($tot['stap2'] ?? 0),
    'klaar' => (int)($tot['klaar'] ?? 0)
  ];
}

function zuri_bezoek_verwerk($chat, $cb, $m, $L, $geheim, $nu) {
  $L = bot_mensen_taal_ok($L);
  $T = zuri_bezoek_teksten()[$L];
  $K = $T['knop'];
  $cbId = $cb && isset($cb['id']) ? (string)$cb['id'] : '';
  $d = $cb && isset($cb['data']) && is_string($cb['data']) ? $cb['data'] : '';
  $vandaag = gmdate('Y-m-d', $nu);
  $code = zuri_bezoek_code($chat, $geheim);

  // Bij "Nee, jonger dan 18": vriendelijk stoppen en NIETS bewaren (ook evt. eerder record wissen)
  if ($cb && $d === 'zb:nee18') {
    bot_bestand(ZURI_BEZOEK_BESTAND, function (&$db) use ($code, $nu) {
      zuri_bezoek_schoon($db, $nu);
      unset($db['bezoekers'][$code]);
      return true;
    });
    return [
      'chat' => $chat,
      'cb' => $cbId,
      'tekst' => $T['nee18'],
      'markup' => null
    ];
  }

  // Controleer daglimieten (zonder nieuwe bezoeker op te slaan voordat 18+ is bevestigd)
  $remUit = '';
  $huidig = null;
  bot_bestand(ZURI_BEZOEK_BESTAND, function (&$db) use ($code, $vandaag, $nu, &$remUit, &$huidig) {
    zuri_bezoek_schoon($db, $nu);
    if (($db['dag'] ?? '') !== $vandaag) {
      $db['dag'] = $vandaag;
      $db['dag_n'] = 0;
    }
    if ((int)$db['dag_n'] >= ZURI_BEZOEK_TOTAAL_DAG_MAX) {
      $remUit = 'dag';
      return false;
    }
    if (isset($db['bezoekers'][$code]) && is_array($db['bezoekers'][$code])) {
      $b = $db['bezoekers'][$code];
      $pDag = ($b['dag'] ?? '') === $vandaag ? (int)($b['dag_n'] ?? 0) : 0;
      if ($pDag >= ZURI_BEZOEK_DAG_MAX) {
        $remUit = 'persoon';
        return false;
      }
      $db['bezoekers'][$code]['dag'] = $vandaag;
      $db['bezoekers'][$code]['dag_n'] = $pDag + 1;
      $db['bezoekers'][$code]['laatst'] = $nu;
      $huidig = $db['bezoekers'][$code];
    }
    $db['dag_n'] = (int)$db['dag_n'] + 1;
    return true;
  });

  if ($remUit === 'persoon') {
    return ['chat' => $chat, 'cb' => $cbId, 'tekst' => $T['rem'], 'markup' => null];
  }
  if ($remUit === 'dag') {
    return ['chat' => $chat, 'cb' => $cbId, 'tekst' => $T['rem_dag'], 'markup' => null];
  }

  // Foto's, documenten, locaties of contacten weigeren
  if (!$cb && (!empty($m['photo']) || !empty($m['document']) || !empty($m['location']) || !empty($m['contact']) || !empty($m['video']))) {
    return [
      'chat' => $chat,
      'cb' => '',
      'tekst' => $T['geen_media'],
      'markup' => zuri_met_gevaar_knop(null, $L)
    ];
  }

  // Eerste contact (nog niet 18+ bevestigd) en geen zb:ja18 knop -> stel eerst 18+ vraag (bewaar nog niets)
  if ($huidig === null && !($cb && $d === 'zb:ja18')) {
    return [
      'chat' => $chat,
      'cb' => $cbId,
      'tekst' => $T['vraag18'],
      'markup' => zuri_met_gevaar_knop(['inline_keyboard' => [
        [['text' => $K['ja18'], 'callback_data' => 'zb:ja18']],
        [['text' => $K['nee18'], 'callback_data' => 'zb:nee18']]
      ]], $L)
    ];
  }

  // 18+ bevestigd -> start stap 1 en bewaar alleen onleesbare code, taal en voortgang
  if ($cb && $d === 'zb:ja18') {
    bot_bestand(ZURI_BEZOEK_BESTAND, function (&$db) use ($code, $L, $vandaag, $nu) {
      zuri_bezoek_schoon($db, $nu);
      $nieuw = !isset($db['bezoekers'][$code]);
      $db['bezoekers'][$code] = [
        'taal' => $L,
        'stap' => 1,
        'dag' => $vandaag,
        'dag_n' => 1,
        'laatst' => $nu
      ];
      if ($nieuw) {
        if (!isset($db['totalen']) || !is_array($db['totalen'])) $db['totalen'] = [];
        $db['totalen']['gestart'] = (int)($db['totalen']['gestart'] ?? 0) + 1;
      }
      return true;
    });
    return [
      'chat' => $chat,
      'cb' => $cbId,
      'tekst' => $T['stap1'],
      'markup' => zuri_met_gevaar_knop(['inline_keyboard' => [
        [['text' => $K['film_link'], 'url' => zuri_bezoek_film_url($L)]],
        [['text' => $K['film_klaar'], 'callback_data' => 'zb:stap2']]
      ]], $L)
    ];
  }

  // Stap 2: binnenplaats kiezen
  if ($cb && $d === 'zb:stap2') {
    bot_bestand(ZURI_BEZOEK_BESTAND, function (&$db) use ($code, $L, $nu) {
      if (isset($db['bezoekers'][$code])) {
        $was = (int)($db['bezoekers'][$code]['stap'] ?? 0);
        $db['bezoekers'][$code]['stap'] = max($was, 2);
        $db['bezoekers'][$code]['taal'] = $L;
        $db['bezoekers'][$code]['laatst'] = $nu;
        if ($was < 2) {
          if (!isset($db['totalen']) || !is_array($db['totalen'])) $db['totalen'] = [];
          $db['totalen']['stap2'] = (int)($db['totalen']['stap2'] ?? 0) + 1;
        }
      }
      return true;
    });
    return [
      'chat' => $chat,
      'cb' => $cbId,
      'tekst' => $T['stap2'],
      'markup' => zuri_met_gevaar_knop(['inline_keyboard' => [
        [['text' => $K['hof_a'], 'callback_data' => 'zb:stap3:a']],
        [['text' => $K['hof_b'], 'callback_data' => 'zb:stap3:b']]
      ]], $L)
    ];
  }

  // Stap 3: wat was onduidelijk?
  if ($cb && ($d === 'zb:stap3:a' || $d === 'zb:stap3:b')) {
    bot_bestand(ZURI_BEZOEK_BESTAND, function (&$db) use ($code, $L, $nu) {
      if (isset($db['bezoekers'][$code])) {
        $db['bezoekers'][$code]['stap'] = max((int)($db['bezoekers'][$code]['stap'] ?? 0), 3);
        $db['bezoekers'][$code]['taal'] = $L;
        $db['bezoekers'][$code]['laatst'] = $nu;
      }
      return true;
    });
    $reactie = $d === 'zb:stap3:a' ? $T['stap2_a'] : $T['stap2_b'];
    return [
      'chat' => $chat,
      'cb' => $cbId,
      'tekst' => $reactie . "\n\n" . $T['stap3'],
      'markup' => zuri_met_gevaar_knop(['inline_keyboard' => [
        [['text' => $K['ond_geen'], 'callback_data' => 'zb:klaar:geen']],
        [['text' => $K['ond_film'], 'callback_data' => 'zb:klaar:film']],
        [['text' => $K['ond_taak'], 'callback_data' => 'zb:klaar:taak']]
      ]], $L)
    ];
  }

  // Afronden (via knop of korte tekst in stap 3; tekst zelf wordt NIET opgeslagen)
  $stap = (int)($huidig['stap'] ?? 1);
  if (($cb && preg_match('/^zb:klaar:(geen|film|taak)$/', $d)) || (!$cb && $stap === 3)) {
    bot_bestand(ZURI_BEZOEK_BESTAND, function (&$db) use ($code, $L, $nu) {
      if (isset($db['bezoekers'][$code])) {
        $was = (int)($db['bezoekers'][$code]['stap'] ?? 0);
        $db['bezoekers'][$code]['stap'] = 4;
        $db['bezoekers'][$code]['taal'] = $L;
        $db['bezoekers'][$code]['laatst'] = $nu;
        if ($was < 4) {
          if (!isset($db['totalen']) || !is_array($db['totalen'])) $db['totalen'] = [];
          $db['totalen']['klaar'] = (int)($db['totalen']['klaar'] ?? 0) + 1;
        }
      }
      return true;
    });
    return [
      'chat' => $chat,
      'cb' => $cbId,
      'tekst' => $T['klaar'],
      'markup' => zuri_met_gevaar_knop(['inline_keyboard' => [
        [['text' => $K['dc_worden'], 'url' => zuri_bezoek_dc_url($L)]]
      ]], $L)
    ];
  }

  // Anders: toon de huidige stap opnieuw (nooit AI, nooit echte taak)
  if ($stap === 1) {
    return [
      'chat' => $chat,
      'cb' => $cbId,
      'tekst' => $T['stap1'],
      'markup' => zuri_met_gevaar_knop(['inline_keyboard' => [
        [['text' => $K['film_link'], 'url' => zuri_bezoek_film_url($L)]],
        [['text' => $K['film_klaar'], 'callback_data' => 'zb:stap2']]
      ]], $L)
    ];
  }
  if ($stap === 2) {
    return [
      'chat' => $chat,
      'cb' => $cbId,
      'tekst' => $T['stap2'],
      'markup' => zuri_met_gevaar_knop(['inline_keyboard' => [
        [['text' => $K['hof_a'], 'callback_data' => 'zb:stap3:a']],
        [['text' => $K['hof_b'], 'callback_data' => 'zb:stap3:b']]
      ]], $L)
    ];
  }
  return [
    'chat' => $chat,
    'cb' => $cbId,
    'tekst' => $T['klaar'],
    'markup' => zuri_met_gevaar_knop(['inline_keyboard' => [
      [['text' => $K['dc_worden'], 'url' => zuri_bezoek_dc_url($L)]]
    ]], $L)
  ];
}
