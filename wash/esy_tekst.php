<?php
/* Vaste teksten, knoppen en kennis-lader voor Esy - Fit & Fun (opdracht 80).
 * - Antwoorden komen uitsluitend uit kennis/esy_nl.json en kennis/esy_en.json.
 * - Geen AI, geen medische beoordeling, geen namen of privégegevens.
 */
if (isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) { http_response_code(404); exit; }

function esy_taal_ok($taal) {
  $t = strtolower(substr(trim((string)$taal), 0, 2));
  return $t === 'nl' ? 'nl' : 'en';
}

function esy_kennis($taal) {
  static $cache = [];
  $L = esy_taal_ok($taal);
  if (isset($cache[$L])) return $cache[$L];
  $pad = dirname(__DIR__) . '/kennis/esy_' . $L . '.json';
  $raw = is_readable($pad) ? @file_get_contents($pad) : '';
  $j = json_decode((string)$raw, true);
  $cache[$L] = is_array($j) ? $j : ['knowledge' => [], 'fixed_replies' => []];
  return $cache[$L];
}

function esy_vaste_tekst($taal, $sleutel) {
  $k = esy_kennis($taal);
  return isset($k['fixed_replies'][$sleutel]) ? (string)$k['fixed_replies'][$sleutel] : '';
}

function esy_kennis_item($taal, $id) {
  $k = esy_kennis($taal);
  foreach ($k['knowledge'] as $row) {
    if (($row['id'] ?? '') === $id) return $row;
  }
  return null;
}

function esy_teksten() {
  return [
    'nl' => [
      'welkom' => "Ik ben Esy, een computer. Ik help je met de hardloop-app en de voedingsapp.\nSchrijf hier geen eetlijst of privégegevens.",
      'onbekend' => "Gaat het niet goed met je, of maak je je zorgen over je lichaam of je eten? Praat met een arts of iemand die je vertrouwt. Bij spoed: bel het noodnummer.\n\nDat weet ik niet. Kies een knop hieronder of vraag het aan Ama.",
      'nood' => "Stop meteen met sporten en blijf niet alleen. Bel bij ernstige klachten zoals pijn op de borst, flauwvallen of benauwdheid direct het noodnummer. Gaat het niet goed met je of maak je je zorgen over je lichaam of je eten? Praat vandaag met een arts of iemand die je vertrouwt.",
      'grens' => 'Je hebt het maximum aantal berichten voor vandaag bereikt. Probeer het morgen opnieuw of open de app zelf.',
      'hardlopen_kop' => 'Hardloop-app — kies een vraag of open de app:',
      'voeding_kop' => 'Voedingsapp — kies een vraag of open de app:',
      'faq_kop' => 'Veelgestelde vragen — kies een vraag:',
      'knop' => [
        'hardlopen' => 'Hardlopen',
        'voeding' => 'Voeding',
        'faq' => 'Veelgestelde vragen',
        'ama' => 'Vraag het Ama',
        'niet_goed' => 'Ik voel me niet goed',
        'open_run' => 'Open hardloop-app',
        'open_food' => 'Open voedingsapp',
        'terug' => 'Terug',
        'taal' => 'English'
      ]
    ],
    'en' => [
      'welkom' => "I am Esy, a computer. I help you with the running app and the food app.\nDo not write a food list or personal details here.",
      'onbekend' => "Are you not feeling well, or are you worried about your body or your eating? Talk to a doctor or someone you trust. In an emergency: call your local emergency number.\n\nI do not know that. Choose a button below or ask Ama.",
      'nood' => "Stop exercising right away and do not stay alone. For serious symptoms such as chest pain, fainting, or trouble breathing, call your local emergency number right away. Are you not feeling well or worried about your body or your eating? Talk to a doctor or someone you trust today.",
      'grens' => 'You have reached the maximum number of messages for today. Try again tomorrow or open the app yourself.',
      'hardlopen_kop' => 'Running app — choose a question or open the app:',
      'voeding_kop' => 'Food app — choose a question or open the app:',
      'faq_kop' => 'Frequently asked questions — choose a question:',
      'knop' => [
        'hardlopen' => 'Running',
        'voeding' => 'Food',
        'faq' => 'Frequently asked questions',
        'ama' => 'Ask Ama',
        'niet_goed' => 'I do not feel well',
        'open_run' => 'Open running app',
        'open_food' => 'Open food app',
        'terug' => 'Back',
        'taal' => 'Nederlands'
      ]
    ]
  ];
}

function esy_t($taal, $sleutel) {
  $L = esy_taal_ok($taal);
  $T = esy_teksten();
  return isset($T[$L][$sleutel]) ? $T[$L][$sleutel] : ($T['en'][$sleutel] ?? '');
}
