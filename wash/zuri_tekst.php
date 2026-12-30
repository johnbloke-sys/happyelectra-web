<?php
/* Alle vaste teksten van Zuri op één plek (NL en EN), zodat andere talen er later makkelijk bij kunnen.
 * - Eenvoudig, voor volwassenen (18+), vrouw of man.
 * - Geen emoji, geen beloftes, geen verboden woorden, geen losse bedragen (die komen uit steden.js).
 */
if (isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) { http_response_code(404); exit; }

function zuri_teksten() {
  static $T = null;
  if ($T !== null) return $T;
  return $T = [
    'nl' => [
      'vreemde' => 'Hoi. Ik ben Zuri. Je hebt een persoonlijke uitnodiging van John nodig om hier te werken. Heb je een algemene vraag over Hi Happy Electra? Stel die gerust aan Ama.',
      'code_verlopen' => 'Deze uitnodiging is verlopen of al gebruikt. Vraag John om een nieuwe link, of stel een algemene vraag aan Ama.',
      'welkom' => "Hoi {naam}. Ik ben Zuri, een computer. Ik help je met je taak. John leest je resultaat.\n\nKies hieronder wat je wilt doen.",
      'welkom_ai' => "Hoi {naam}. Ik ben Zuri, een computer. AI van Google helpt soms om het goede antwoord te kiezen. Ik help je met je taak. John leest je resultaat.\n\nKies hieronder wat je wilt doen.",
      'geen_taak' => 'John heeft nog geen taak voor je klaargezet. Je krijgt een bericht zodra die er is.',
      'nieuwe_taak' => "Hoi {naam}, John heeft een nieuwe taak voor je klaargezet: {titel} ({code}).\n\nTik op Mijn taak om de details te zien.",
      'al_bezig' => 'Je doet al mee. Kies hieronder wat je wilt doen.',
      'groet' => 'Hoi {naam}. Kies hieronder wat je wilt doen.',
      'geld' => 'John kijkt je taak eerst na. Daarna regelt hij de vergoeding. Heb je een vraag over je vergoeding? Schrijf John.',
      'bedankt' => 'Graag gedaan. Succes met je werk.',
      'taak_kop' => "Jouw taak: {titel} ({code})\nStad: {stad}\nTijd (schatting): ca. {minuten} minuten\nVergoeding: {bedrag}\nVoortgang: {gedaan} van {totaal} stappen\n\nOpen de vragenlijst op de website. Vul daar je antwoorden in.",
      'vink_kop' => "Afvinken voor {titel} ({code}).\nTik op een stap om hem aan of uit te vinken.",
      'vink_klaar' => 'Alle stappen staan aangevinkt. Mooi werk. John bekijkt je resultaat.',
      'hulp' => "Met de knoppen zie je je taak, open je de vragenlijst op de website en vink je stappen af.\n\nHeb je een vraag over de inhoud of over je werk? Gebruik Vraag het Ama of Schrijf John.\n\nWil je dat Zuri jouw gegevens meteen wist? Tik op Wis mijn gegevens.",
      'pauze_aan' => 'Pauze staat aan. Zuri stuurt je geen herinneringen meer tot je op Hervatten tikt.',
      'pauze_uit' => 'Welkom terug. Pauze staat uit.',
      'onbekend' => "Dat begrijp ik niet. Kies een knop hieronder.\n\nIs er gevaar of is iemand gewond? Raak niets aan en haal nu hulp.",
      'onbekend_2' => "Ik begrijp het nog steeds niet. Ik ben een eenvoudige computer en ken alleen korte vragen over je taak. Schrijf John, hij helpt je verder.\n\nIs er gevaar of is iemand gewond? Raak niets aan en haal nu hulp.",
      'ai_onbekend' => 'Dat weet ik niet. Kies Vraag het Ama of Schrijf John.',
      'vangnet' => 'Is er gevaar of is iemand gewond? Raak niets aan en haal nu hulp.',
      'herinnering' => "Hoi {naam}, een vriendelijke herinnering voor je taak: {titel} ({code}).\nJe doet dit op je eigen tempo. Er is geen haast. Wil je even geen berichten? Tik op Pauze.",
      'wis_vraag' => 'Weet je zeker dat je al je gegevens bij Zuri meteen wilt wissen? Je kunt daarna alleen terug met een nieuwe uitnodiging van John.',
      'wis_gedaan' => 'Je gegevens bij Zuri zijn gewist. Dank voor je hulp.',
      'knop' => [
        'taak' => 'Mijn taak',
        'open' => 'Vragenlijst openen',
        'vink' => 'Afvinken',
        'volgende' => 'Volgende stap',
        'meenemen' => 'Wat neem ik mee',
        'hulp' => 'Hulp',
        'pauze' => 'Pauze',
        'hervat' => 'Hervatten',
        'ama' => 'Vraag het Ama',
        'john' => 'Schrijf John',
        'gevaar' => 'Gevaar',
        'gif' => 'Iets giftigs binnengekregen',
        'wis' => 'Wis mijn gegevens',
        'wis_ja' => 'Ja, wis mijn gegevens',
        'terug' => 'Terug'
      ]
    ],
    'en' => [
      'vreemde' => 'Hi. I am Zuri. You need a personal invitation from John to work here. Do you have a general question about Hi Happy Electra? Feel free to ask Ama.',
      'code_verlopen' => 'This invitation has expired or has already been used. Ask John for a new link, or ask Ama a general question.',
      'welkom' => "Hi {naam}. I am Zuri, a computer. I help you with your task. John reads your result.\n\nChoose what you want to do below.",
      'welkom_ai' => "Hi {naam}. I am Zuri, a computer. Google AI sometimes helps choose the right answer. I help you with your task. John reads your result.\n\nChoose what you want to do below.",
      'geen_taak' => 'John has not assigned a task for you yet. You will get a message as soon as one is ready.',
      'nieuwe_taak' => "Hi {naam}, John has assigned a new task for you: {titel} ({code}).\n\nTap My task to see the details.",
      'al_bezig' => 'You are already taking part. Choose what you want to do below.',
      'groet' => 'Hi {naam}. Choose what you want to do below.',
      'geld' => 'John reviews your task first. After that he arranges the fee. Do you have a question about your fee? Write to John.',
      'bedankt' => 'You are welcome. Good luck with your work.',
      'taak_kop' => "Your task: {titel} ({code})\nCity: {stad}\nTime (estimate): about {minuten} minutes\nFee: {bedrag}\nProgress: {gedaan} of {totaal} steps\n\nOpen the questionnaire on the website and fill in your answers there.",
      'vink_kop' => "Checklist for {titel} ({code}).\nTap a step to check or uncheck it.",
      'vink_klaar' => 'All steps are checked off. Well done. John will review your result.',
      'hulp' => "Use the buttons to see your task, open the questionnaire on the website and check off steps.\n\nDo you have a question about the work? Tap Ask Ama or Write to John.\n\nWant Zuri to delete your data right away? Tap Delete my data.",
      'pauze_aan' => 'Pause is on. Zuri will not send reminders until you tap Resume.',
      'pauze_uit' => 'Welcome back. Pause is off.',
      'onbekend' => "I do not understand that. Choose a button below.\n\nIs there danger or is someone hurt? Touch nothing and get help now.",
      'onbekend_2' => "I still do not understand. I am a simple computer and only know short questions about your task. Write to John, he will help you.\n\nIs there danger or is someone hurt? Touch nothing and get help now.",
      'ai_onbekend' => 'I do not know that. Tap Ask Ama or Write to John.',
      'vangnet' => 'Is there danger or is someone hurt? Touch nothing and get help now.',
      'herinnering' => "Hi {naam}, a friendly reminder for your task: {titel} ({code}).\nTake your time. There is no rush. Want no messages for now? Tap Pause.",
      'wis_vraag' => 'Are you sure you want to delete all your data in Zuri right away? You will need a new invitation from John to return.',
      'wis_gedaan' => 'Your data in Zuri has been deleted. Thank you for your help.',
      'knop' => [
        'taak' => 'My task',
        'open' => 'Open questionnaire',
        'vink' => 'Check off',
        'volgende' => 'Next step',
        'meenemen' => 'What to bring',
        'hulp' => 'Help',
        'pauze' => 'Pause',
        'hervat' => 'Resume',
        'ama' => 'Ask Ama',
        'john' => 'Write to John',
        'gevaar' => 'Danger',
        'gif' => 'Swallowed something poisonous',
        'wis' => 'Delete my data',
        'wis_ja' => 'Yes, delete my data',
        'terug' => 'Back'
      ]
    ]
  ];
}

/* Open taken op de site: alleen titel en korte afvinkstappen. De echte vragen blijven uitsluitend op de site. */
function zuri_taken_meta() {
  static $M = null;
  if ($M !== null) return $M;
  return $M = [
    'DC-T0' => [
      'titel' => ['nl' => 'Erf-tip: past deze binnenplaats?', 'en' => 'Compound tip: does it fit?'],
      'stappen' => [
        'nl' => ['Binnenplaats gekozen en toestemming gevraagd', 'Vragenlijst op de site geopend en ingevuld', 'Antwoorden nagekeken en verstuurd'],
        'en' => ['Compound chosen and permission asked', 'Questionnaire opened and filled in on the site', 'Answers checked and sent']
      ]
    ],
    'DC-T0b' => [
      'titel' => ['nl' => 'Atelier-tip: past dit naai-atelier?', 'en' => 'Workshop tip: does this sewing shop fit?'],
      'stappen' => [
        'nl' => ['Naai-atelier gekozen en toestemming gevraagd', 'Vragenlijst op de site geopend en ingevuld', 'Antwoorden nagekeken en verstuurd'],
        'en' => ['Sewing workshop chosen and permission asked', 'Questionnaire opened and filled in on the site', 'Answers checked and sent']
      ]
    ],
    'DC-T2' => [
      'titel' => ['nl' => 'Erf-bezoek', 'en' => 'Compound visit'],
      'stappen' => [
        'nl' => ['Afspraak gemaakt op een passende binnenplaats', 'Plek, water, zon en afvoer bekeken', 'Gesproken met de mama en 2 wasvrouwen', 'Vragenlijst met foto op de site verstuurd'],
        'en' => ['Visit arranged at a suitable compound', 'Checked space, water, sun and drain', 'Talked with the mama and 2 washerwomen', 'Sent questionnaire with photo on the site']
      ]
    ],
    'LANG-T1' => [
      'titel' => ['nl' => 'Taaltaak 1 (Dakar)', 'en' => 'Language task 1 (Dakar)'],
      'stappen' => [
        'nl' => ['Taak op de site geopend', 'Antwoorden ingevuld', 'Verstuurd naar John'],
        'en' => ['Task opened on the site', 'Answers filled in', 'Sent to John']
      ]
    ],
    'LANG-T2' => [
      'titel' => ['nl' => 'Taaltaak 2 (Dakar)', 'en' => 'Language task 2 (Dakar)'],
      'stappen' => [
        'nl' => ['Taak op de site geopend', 'Antwoorden ingevuld', 'Verstuurd naar John'],
        'en' => ['Task opened on the site', 'Answers filled in', 'Sent to John']
      ]
    ],
    'LANG-T3' => [
      'titel' => ['nl' => 'Taaltaak 3 (Dakar)', 'en' => 'Language task 3 (Dakar)'],
      'stappen' => [
        'nl' => ['Taak op de site geopend', 'Antwoorden ingevuld', 'Verstuurd naar John'],
        'en' => ['Task opened on the site', 'Answers filled in', 'Sent to John']
      ]
    ],
    'LANG-T4' => [
      'titel' => ['nl' => 'Taaltaak 4 (Dakar)', 'en' => 'Language task 4 (Dakar)'],
      'stappen' => [
        'nl' => ['Taak op de site geopend', 'Antwoorden ingevuld', 'Verstuurd naar John'],
        'en' => ['Task opened on the site', 'Answers filled in', 'Sent to John']
      ]
    ],
    'LANG-T5' => [
      'titel' => ['nl' => 'Taaltaak 5 (Kigali)', 'en' => 'Language task 5 (Kigali)'],
      'stappen' => [
        'nl' => ['Taak op de site geopend', 'Antwoorden ingevuld', 'Verstuurd naar John'],
        'en' => ['Task opened on the site', 'Answers filled in', 'Sent to John']
      ]
    ],
    'LANG-T6' => [
      'titel' => ['nl' => 'Taaltaak 6 (Kigali)', 'en' => 'Language task 6 (Kigali)'],
      'stappen' => [
        'nl' => ['Taak op de site geopend', 'Antwoorden ingevuld', 'Verstuurd naar John'],
        'en' => ['Task opened on the site', 'Answers filled in', 'Sent to John']
      ]
    ],
    'LANG-T7' => [
      'titel' => ['nl' => 'Taaltaak 7 (Kigali)', 'en' => 'Language task 7 (Kigali)'],
      'stappen' => [
        'nl' => ['Taak op de site geopend', 'Antwoorden ingevuld', 'Verstuurd naar John'],
        'en' => ['Task opened on the site', 'Answers filled in', 'Sent to John']
      ]
    ],
    'LANG-T8' => [
      'titel' => ['nl' => 'Taaltaak 8 (Kigali)', 'en' => 'Language task 8 (Kigali)'],
      'stappen' => [
        'nl' => ['Taak op de site geopend', 'Antwoorden ingevuld', 'Verstuurd naar John'],
        'en' => ['Task opened on the site', 'Answers filled in', 'Sent to John']
      ]
    ]
  ];
}

function zuri_t($taal, $sleutel, $vervang = []) {
  $T = zuri_teksten();
  $L = isset($T[$taal]) ? $taal : 'en';
  $s = isset($T[$L][$sleutel]) ? $T[$L][$sleutel] : ($T['en'][$sleutel] ?? '');
  return $vervang ? strtr($s, $vervang) : $s;
}
