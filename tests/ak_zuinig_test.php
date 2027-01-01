<?php
/**
 * Test voor de zuinige modus van Ama en Kofi (opdracht 127):
 * - Alle 30 vaste vragen in 5 talen (geen interne regels, geen Nederlands in andere talen, geen beloftes, geen 'ontwerp').
 * - 15 vragen die juist naar de AI moeten (null uit ak_vast_antwoord).
 * - Kennisselectie (ideale binnenplaats, stomen, soep, en alle vragen uit ak_testvragen.json).
 */
require_once dirname(__DIR__) . '/wash/ak.php';

$fouten = [];
$checks = 0;

$vasteVragen = [
  1  => ['nl'=>'Wat kost de wasmachine?','en'=>'How much does the washing machine cost?','fr'=>'Combien coute la machine a laver?','es'=>'Cuanto cuesta la lavadora?','sw'=>'Bei ya mashine ya kufulia?'],
  2  => ['nl'=>'Hoeveel kost het huren?','en'=>'How much does renting cost?','fr'=>'Combien coute la location?','es'=>'Cuanto cuesta alquilar?','sw'=>'Kukodisha ni bei gani?'],
  3  => ['nl'=>'Wat is Premium?','en'=>'What is Premium?','fr'=>'C est quoi Premium?','es'=>'Que es Premium?','sw'=>'Premium ni nini?'],
  4  => ['nl'=>'Kopen of huren?','en'=>'Buy or rent?','fr'=>'Puis je acheter?','es'=>'Puedo comprar?','sw'=>'Naweza kununua?'],
  5  => ['nl'=>'Waarom zeggen jullie niet PayGo?','en'=>'Why not PayGo?','fr'=>'Pourquoi pas PayGo?','es'=>'Por que no PayGo?','sw'=>'Kwa nini si PayGo?'],
  6  => ['nl'=>'Wanneer begint het?','en'=>'When does it start?','fr'=>'Quand ca commence?','es'=>'Cuando empieza?','sw'=>'Linaanza lini?'],
  7  => ['nl'=>'Hoe betaal ik?','en'=>'How do I pay?','fr'=>'Comment payer?','es'=>'Como pago?','sw'=>'Ninalipaje?'],
  8  => ['nl'=>'Moet ik aanbetalen?','en'=>'Do I need a deposit?','fr'=>'Faut il un acompte?','es'=>'Hay fianza?','sw'=>'Je kuna amana?'],
  9  => ['nl'=>'Zit onderhoud erin?','en'=>'Is maintenance included?','fr'=>'Et si ca casse?','es'=>'Y si se rompe?','sw'=>'Ikiwa itaharibika?'],
  10 => ['nl'=>'Wat is Hi Happy Electra?','en'=>'What is Hi Happy Electra?','fr'=>'C est quoi Happy Electra?','es'=>'Que es Happy Electra?','sw'=>'Happy Electra ni nini?'],
  11 => ['nl'=>'Welke steden?','en'=>'Which cities?','fr'=>'Dans quelles villes?','es'=>'En que ciudades?','sw'=>'Miji ipi?'],
  12 => ['nl'=>'Hoe verdien ik?','en'=>'How do I earn?','fr'=>'Comment gagner?','es'=>'Como gano?','sw'=>'Ninapataje malipo?'],
  13 => ['nl'=>'Wat doet de Mama?','en'=>'What does Mama do?','fr'=>'Que fait la Mama?','es'=>'Que hace la Mama?','sw'=>'Mama anafanya nini?'],
  14 => ['nl'=>'Wat is de ideale binnenplaats?','en'=>'What is the ideal compound?','fr'=>'Quelle est la cour ideale?','es'=>'Cual es el patio ideal?','sw'=>'Kiwanja bora ni kipi?'],
  15 => ['nl'=>'Hoe werkt de wasmachine?','en'=>'How does the washing machine work?','fr'=>'Comment marche la machine a laver?','es'=>'Como funciona la lavadora?','sw'=>'Mashine ya kufulia inafanyaje kazi?'],
  16 => ['nl'=>'Wat is de Natte Kleding Pers?','en'=>'What is the Wet Clothes Press?','fr'=>'C est quoi la presse a linge?','es'=>'Que es la prensa de ropa?','sw'=>'Kifaa cha kukamua nguo ni nini?'],
  17 => ['nl'=>'Wat is de Solar Naai-Hub?','en'=>'What is the Solar Sewing Hub?','fr'=>'C est quoi le hub couture?','es'=>'Que es el hub de costura?','sw'=>'Kituo cha ushonaji ni nini?'],
  18 => ['nl'=>'Kan een strijkijzer op de Naai-Hub?','en'=>'Can I plug in an iron?','fr'=>'Puis je brancher un fer?','es'=>'Puedo conectar una plancha?','sw'=>'Naweza kuchomeka pasi?'],
  19 => ['nl'=>'Kan ik stoppen?','en'=>'Can I stop?','fr'=>'Puis je arreter?','es'=>'Puedo parar?','sw'=>'Naweza kuacha?'],
  20 => ['nl'=>'Vanaf welke leeftijd?','en'=>'What age?','fr'=>'Quel age?','es'=>'Que edad?','sw'=>'Umri gani?'],
  21 => ['nl'=>'Wat als het bewolkt is?','en'=>'What if it is cloudy?','fr'=>'Et s il y a des nuages?','es'=>'Y si esta nublado?','sw'=>'Ikiwa kuna mawingu?'],
  22 => ['nl'=>'Wat is de Alles-Beschermer?','en'=>'What is the All-Protector?','fr'=>'C est quoi l All-Protector?','es'=>'Que es el All-Protector?','sw'=>'All-Protector ni nini?'],
  23 => ['nl'=>'Werkt dit offline?','en'=>'Does it work offline?','fr'=>'Sans internet?','es'=>'Sin internet?','sw'=>'Bila intaneti?'],
  24 => ['nl'=>'Blijf ik anoniem?','en'=>'Am I anonymous?','fr'=>'Suis je anonyme?','es'=>'Soy anonimo?','sw'=>'Je ni siri?'],
  25 => ['nl'=>'Kan ik een start-up beginnen?','en'=>'Can I start a startup?','fr'=>'Puis je lancer une startup?','es'=>'Puedo empezar un negocio?','sw'=>'Naweza kuanza biashara?'],
  26 => ['nl'=>'Moet ik zelf gereedschap hebben?','en'=>'Do I need my own tools?','fr'=>'Dois je avoir mes outils?','es'=>'Necesito mis propias herramientas?','sw'=>'Je ninahitaji vifaa vyangu?'],
  27 => ['nl'=>'Wat is de Alles-Koker?','en'=>'What is the All-Cooker?','fr'=>'C est quoi l All-Cooker?','es'=>'Que es el All-Cooker?','sw'=>'All-Cooker ni nini?'],
  28 => ['nl'=>'Wat is de ZonTap?','en'=>'What is SunTap?','fr'=>'C est quoi SunTap?','es'=>'Que es SunTap?','sw'=>'SunTap ni nini?'],
  29 => ['nl'=>'Hoe snel word ik uitbetaald?','en'=>'How fast do I get paid?','fr'=>'Quand suis je paye?','es'=>'Cuando me pagan?','sw'=>'Nitalipwa lini?'],
  30 => ['nl'=>'Kunnen we samenwerken?','en'=>'Can we partner?','fr'=>'Pouvons nous collaborer?','es'=>'Podemos colaborar?','sw'=>'Tunaweza kushirikiana?'],
];

$nlLekken = ['Schatting in Kumasi', 'per teil', 'ongeveer ', 'Wasmachine (ZonTon', 'bij elke vraag', 'INTERNE REGEL', 'die moeten we nog bouwen'];

foreach ($vasteVragen as $nr => $talen) {
  foreach ($talen as $L => $vraag) {
    $checks++;
    $antw = ak_vast_antwoord($vraag, $L);
    if ($antw === null || trim($antw) === '') {
      $fouten[] = "Vaste vraag #$nr ($L) gaf null: $vraag";
      continue;
    }
    if (stripos($antw, 'bij elke vraag') !== false || stripos($antw, 'INTERNE REGEL') !== false) {
      $fouten[] = "Interne regel lekt bij #$nr ($L): $antw";
    }
    if (stripos($antw, 'snel vervangen') !== false || stripos($antw, 'replace parts quickly') !== false) {
      $fouten[] = "Belofte over snel vervangen bij #$nr ($L): $antw";
    }
    if ($L === 'nl' && stripos($antw, 'ontwerp') !== false) {
      $fouten[] = "Woord 'ontwerp' in #$nr (nl): $antw";
    }
    if ($L !== 'nl') {
      foreach ($nlLekken as $lek) {
        if (stripos($antw, $lek) !== false) {
          $fouten[] = "Nederlands lekt in $L bij #$nr ('$lek'): $antw";
        }
      }
    }
  }
}

// 15 vragen die juist naar de AI moeten (null)
$naarAi = [
  ['Wat kost het repareren van de wasmachine?', 'nl'],
  ['Hoeveel kost het om een wasmachine te bouwen?', 'nl'],
  ['Mijn stopcontact heeft geen aarde', 'nl'],
  ['No earth on my socket', 'en'],
  ['Ik kreeg een schok van de koker', 'nl'],
  ['Can I steam food?', 'en'],
  ['How do I make soup?', 'en'],
  ['How much does it cost to build a washing machine?', 'en'],
  ['What does repairing the washing machine cost?', 'en'],
  ['Kan ik banku en rijst tegelijk koken in de koker?', 'nl'],
  ['Hoeveel kost de wasmachine en wanneer komt hij in Kumasi?', 'nl'],
  ['Waarom ruikt mijn snoer verbrand?', 'nl'],
  ['Hoeveel verdient een Data Collector in Lagos voor taak 1a?', 'nl'],
  ['Wat als ik deze week echt niet kan betalen?', 'nl'],
  ['Combien coute la reparation de la machine a laver?', 'fr'],
];

foreach ($naarAi as [$vraag, $L]) {
  $checks++;
  $antw = ak_vast_antwoord($vraag, $L);
  if ($antw !== null) {
    $fouten[] = "Vraag had naar AI gemoeten maar kreeg vast antwoord ($L): $vraag => $antw";
  }
}

// Kennisselectie testen
$kChecks = [
  ['publiek', 'Wat is de ideale binnenplaats?', 'ideale binnenplaats'],
  ['publiek', 'Can I steam food?', 'stomen'],
  ['publiek', 'How do I make soup?', 'soep'],
];
foreach ($kChecks as [$doel, $vraag, $verwacht]) {
  $checks++;
  $k = ak_kennis_zuinig($doel, $vraag);
  if (stripos($k, $verwacht) === false) {
    $fouten[] = "Kennisselectie mist '$verwacht' bij vraag: $vraag";
  }
  if (strlen($k) > 20000) {
    $fouten[] = "Kennisselectie te lang (" . strlen($k) . " tekens) bij vraag: $vraag";
  }
}

// Controleer alle proefvragen uit kennis/ak_testvragen.json op lengte
$tv = json_decode((string)@file_get_contents(dirname(__DIR__) . '/kennis/ak_testvragen.json'), true);
$lengtes = [];
if (is_array($tv) && !empty($tv['vragen'])) {
  foreach ($tv['vragen'] as $item) {
    $v = $item['vraag'] ?? '';
    if ($v === '') continue;
    $checks++;
    $k = ak_kennis_zuinig('publiek', $v);
    $len = strlen($k);
    $lengtes[] = $len;
    if ($len > 20000) {
      $fouten[] = "Proefvraag te lang ($len tekens): $v";
    }
  }
}

$gem = count($lengtes) ? round(array_sum($lengtes) / count($lengtes)) : 0;
$max = count($lengtes) ? max($lengtes) : 0;

if ($fouten) {
  fwrite(STDERR, "FOUT (" . count($fouten) . " fouten op $checks checks):\n- " . implode("\n- ", $fouten) . "\n");
  exit(1);
}
echo "OK ak_zuinig_test: $checks checks geslaagd (proefvragen gem. $gem tekens, max $max tekens)\n";
