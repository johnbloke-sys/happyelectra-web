<?php
/**
 * Test voor de zuinige modus van Ama en Kofi (opdracht 127):
 * - Alle 30 vaste vragen in 5 talen (geen interne regels, geen Nederlands in andere talen, geen beloftes, geen 'ontwerp').
 * - Vragen die juist naar de AI moeten (null uit ak_vast_antwoord).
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

$nlLekken = ['Schatting: ongeveer', 'per teil', 'ongeveer ', 'Wasmachine (ZonTon', 'bij elke vraag', 'INTERNE REGEL', 'die moeten we nog bouwen'];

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

// Tien formuleringen per taal, voor beide coaches.
$maand = [
  'nl' => ['En wasmachine, wat kost die per maand?', 'Wat kost de wasmachine per maand?', 'Hoeveel kost een wasmachine maandelijks?',
    'Wat is de prijs van de wasmachine per maand?', 'Huurprijs van de wasmachine per maand?', 'Wat betaal ik voor de wasmachine per maand?',
    'Hoeveel kost het huren van de wasmachine per maand?', 'En de wasmachine, wat kost hij in de maand?',
    'Wat kost wassen per maand?', 'De wasmachine, hoeveel kost die per maand?'],
  'en' => ['How much is the washing machine per month?', 'And how much is a washing machine a month?', 'How much does the washing machine cost monthly?',
    'What is the monthly price of the washing machine?', 'Monthly cost of a washing machine?', 'How much is washing per month?',
    'How much does it cost to rent a washing machine per month?', 'The washing machine, how much is it a month?',
    'What’s the rental price of the washing machine per month?', 'And how much does a washing machine cost per month?'],
  'fr' => ['Combien coûte la machine à laver par mois ?', 'Et la machine à laver, ça coûte combien par mois ?', 'Prix mensuel de la machine à laver ?',
    'Combien coûte un lave-linge par mois ?', 'Quel est le prix de la machine à laver au mois ?', 'Combien pour la machine à laver par mois ?',
    'Et combien coûte une machine à laver chaque mois ?', 'La machine à laver, combien ça coûte par mois ?',
    'La machine à laver, c’est combien au mois ?', 'Et le lave-linge, ça coûte combien par mois ?'],
  'es' => ['¿Cuánto cuesta la lavadora al mes?', '¿Y la lavadora, cuánto vale por mes?', '¿Cuánto cuesta alquilar la lavadora al mes?',
    '¿Cuál es el precio mensual de la lavadora?', '¿Cuánto vale una lavadora cada mes?', '¿Precio de la lavadora por mes?',
    '¿La lavadora cuánto cuesta al mes?', '¿Y cuánto cuesta una lavadora por mes?', '¿Cuánto vale la lavadora al mes?', '¿Precio mensual de la lavadora?'],
  'sw' => ['Bei ya mashine ya kufulia kwa mwezi?', 'Na mashine ya kufulia ni bei gani kwa mwezi?', 'Mashine ya kufulia inagharimu kiasi gani kwa mwezi?',
    'Mashine ya kufua ni shilingi ngapi kwa mwezi?', 'Gharama ya mashine ya kufulia kwa mwezi?', 'Bei ya kukodisha mashine ya kufulia kwa mwezi?',
    'Mashine ya kufulia kwa mwezi ni bei gani?', 'Na mashine ya kufulia ni ngapi kila mwezi?',
    'Gharama ya kukodisha mashine ya kufua ni shilingi ngapi kwa mwezi?', 'Mashine ya kufulia kwa mwezi ni ngapi?'],
];
$lek = ['nl'=>'Bij elke vraag hoort altijd dat we die nog moeten bouwen.', 'en'=>'Always mention that we still need to build it.',
  'fr'=>'Il faut toujours préciser que la machine reste à construire.', 'es'=>'Siempre hay que mencionar que debemos construirla.',
  'sw'=>'Taja kila mara kwamba bado tunahitaji kuijenga.'];
$bedragen = ak_zuinig_bedragen();
foreach ($maand as $L => $vragen) {
  foreach (['ama','kofi'] as $coach) {
    foreach ($vragen as $vraag) {
      $checks++;
      $a = ak_vast_antwoord($vraag, $L, $coach);
      if (!$a || str_contains($a, 'Kumasi') || !str_contains($a, $bedragen['was_eur']) || ak_lekt_interne_regel($a))
        $fouten[] = "Prijs ontbreekt of regel gelekt ($coach, $L): $vraag";
    }
    $v = ['coach'=>$coach, 'L'=>$L, 'vraag'=>$vragen[0], 'hist'=>[], 'stem'=>false];
    $r = ['candidates'=>[['content'=>['parts'=>[['text'=>json_encode(['kind'=>'antwoord','answer'=>$lek[$L]])]]]]]];
    $uit = ak_nakijk($v, $r, ak_washuur());
    $checks++;
    if ($uit[0] !== 'antwoord' || $uit[1] !== ak_wasprijs_antwoord($L)) $fouten[] = "Geen herstel bij lek ($coach, $L)";
  }
}
foreach (["Hoe lang gaan de accu's van de wasmachine mee?", 'How long do the batteries last?', 'Durée de vie des batteries ?',
          '¿Cuánto duran las baterías?', 'Betri hudumu kwa muda gani?'] as $vraag) {
  $checks++;
  if (!str_contains(ak_kennis_zuinig('publiek', $vraag), 'Levensduur van de accu')) $fouten[] = "Accukennis ontbreekt: $vraag";
}

// Vragen die juist naar de AI moeten (null)
$naarAi = [
  ['Wat kost de wasmachine per maand aan stroom?', 'nl'],
  ['How much is the washing machine repair per month?', 'en'],
  ['Combien coûte la machine à laver par mois en électricité ?', 'fr'],
  ['¿Cuánto cuesta construir la lavadora al mes?', 'es'],
  ['Bei ya umeme wa mashine ya kufulia kwa mwezi?', 'sw'],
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

// Opdracht 131.1: 10 gemengde zinnen per taal (50 totaal) met vaste namen/termen (PayGo, pay as you go, All-Cooker, Cook, Warm, MoMo, M-Pesa, WhatsApp)
$gemengd = [
  'nl' => [
    'Is dit een PayGo systeem of pay as you go?',
    'Hoe werkt pay as you use met MoMo?',
    'Kan ik betalen via M-Pesa of WhatsApp?',
    'Wanneer springt de Alles-Koker van Cook naar Warm?',
    'Werkt de All-Cooker op stroom uit het stopcontact?',
    'Is dit een PayGo systeem voor wassen?',
    'Stuur ik mijn vraag via WhatsApp of hier?',
    'Wat kost de All-Cooker met pay as you use?',
    'Moet de schakelaar op Cook of Warm staan?',
    'Betaal ik mijn huur via MoMo of M-Pesa?'
  ],
  'en' => [
    'Do you use pay go or PayGo for the All-Cooker?',
    'Can I pay with MoMo or M-Pesa via WhatsApp?',
    'When does the Alles-Koker switch from Cook to Warm?',
    'Is this a pay as you go or pay as you use plan?',
    'How much does the Alles-Koker cost per week?',
    'Do I need WhatsApp to pay with MoMo?',
    'Should the button stay on Cook or Warm?',
    'Why do you not call it PayGo?',
    'Can my family rent an All-Cooker using M-Pesa?',
    'Does the All-Cooker work without pay go?'
  ],
  'fr' => [
    'Est-ce un système PayGo ou pay as you go ?',
    'Puis-je payer avec MoMo ou M-Pesa par WhatsApp ?',
    'Comment fonctionne le All-Cooker entre Cook et Warm ?',
    'Pourquoi vous ne dites pas PayGo mais pay as you use ?',
    'Combien coûte la location du Alles-Koker par semaine ?',
    'Faut-il laisser le bouton sur Cook ou Warm ?',
    'Le paiement se fait par MoMo ou par M-Pesa ?',
    'Peut-on poser une question sur WhatsApp ?',
    'Est-ce que vous utilisez pay go pour laver ?',
    'Quand le All-Cooker passe-t-il sur Warm ?'
  ],
  'es' => [
    '¿Es esto un sistema PayGo o pay as you go?',
    '¿Puedo pagar con MoMo o M-Pesa por WhatsApp?',
    '¿Cómo funciona el All-Cooker entre Cook y Warm?',
    '¿Por qué dicen pay as you use y no PayGo?',
    '¿Cuánto cuesta alquilar el Alles-Koker cada semana?',
    '¿Debo dejar el botón en Cook o en Warm?',
    '¿Se paga con MoMo o con M-Pesa después?',
    '¿Tienen ayuda por WhatsApp para tareas?',
    '¿Usan pay go o alquiler normal?',
    '¿Cuándo cambia el All-Cooker de Cook a Warm?'
  ],
  'sw' => [
    'Je, hii ni PayGo au pay as you go?',
    'Naweza kulipa kwa MoMo au M-Pesa kupitia WhatsApp?',
    'All-Cooker inafanya kazi vipi kati ya Cook na Warm?',
    'Kwa nini hamsemi PayGo bali pay as you use?',
    'Kukodi Alles-Koker ni bei gani kwa wiki?',
    'Je, swichi ibaki kwenye Cook au Warm?',
    'Unalipa kwa MoMo au M-Pesa baada ya kutumia?',
    'Naweza kutuma ujumbe kwenye WhatsApp kwa msaada?',
    'Je, mnatumia pay go kwa mashine ya kufulia?',
    'All-Cooker inabadilika lini kutoka Cook kwenda Warm?'
  ]
];
foreach ($gemengd as $L => $zinnen) {
  foreach ($zinnen as $z) {
    $checks++;
    $got = ak_tg_taal($z, $L);
    if ($got !== $L) {
      $fouten[] = "ak_tg_taal wisselde onterecht ($L -> $got): $z";
    }
  }
}
// Gevaarzinnen in een andere taal moeten de gevaartaal behouden
$gevaarAnder = [
  ['smoke is coming out of the plug', 'nl', 'en'],
  ['il y a des etincelles sur la prise', 'nl', 'fr'],
  ['sale humo del enchufe', 'nl', 'es'],
  ['moshi unatoka kwenye soketi', 'nl', 'sw'],
  ['er komt rook uit het stopcontact', 'en', 'nl']
];
foreach ($gevaarAnder as [$z, $chatL, $verwachtL]) {
  $checks++;
  $gt = ''; $gif = false;
  $g = ak_gevaar($z, $gt, $gif);
  $gl = ak_tg_taal($z, $gt ?: $chatL);
  if ($g === '' || $gl !== $verwachtL) {
    $fouten[] = "Gevaarzin andere taal fout ($chatL, verwacht $verwachtL, kreeg g='$g' gl='$gl'): $z";
  }
}

// Opdracht 131.2: alle kookvragen in 5 talen -> het goede stuk uit koken.json staat bij de eerste drie
$kookVragen = [
  'Hoe kook ik rijst?' => [
    'nl' => 'Hoe kook ik rijst in de Alles-Koker?',
    'en' => 'How do I cook rice in the All-Cooker?',
    'fr' => 'Comment cuire le riz dans le All-Cooker ?',
    'es' => '¿Cómo cocino arroz en el All-Cooker?',
    'sw' => 'Ninapikaje wali kwenye All-Cooker?'
  ],
  'Hoe maak ik soep, saus of stoofpot?' => [
    'nl' => 'Hoe maak ik soep of saus in de Alles-Koker?',
    'en' => 'How do I make soup or stew in the All-Cooker?',
    'fr' => 'Comment faire une soupe ou une sauce dans le All-Cooker ?',
    'es' => '¿Cómo hago sopa o guiso en el All-Cooker?',
    'sw' => 'Ninapikaje supu au mchuzi kwenye All-Cooker?'
  ],
  'Kan ik erin bakken?' => [
    'nl' => 'Kan ik bakken in olie in de Alles-Koker?',
    'en' => 'Can I fry in oil in the All-Cooker?',
    'fr' => 'Puis-je frire dans l huile avec le All-Cooker ?',
    'es' => '¿Puedo freír en aceite en el All-Cooker?',
    'sw' => 'Naweza kukaanga kwa mafuta kwenye All-Cooker?'
  ],
  'Kan ik ermee stomen?' => [
    'nl' => 'Kan ik eten stomen met de Alles-Koker?',
    'en' => 'Can I steam food with the All-Cooker?',
    'fr' => 'Puis-je cuire à la vapeur avec le All-Cooker ?',
    'es' => '¿Puedo cocinar al vapor con el All-Cooker?',
    'sw' => 'Naweza kupika kwa mvuke kwenye All-Cooker?'
  ],
  'Hoe kook ik bonen?' => [
    'nl' => 'Hoe kook ik bonen in de Alles-Koker?',
    'en' => 'How do I cook beans in the All-Cooker?',
    'fr' => 'Comment cuire des haricots dans le All-Cooker ?',
    'es' => '¿Cómo cocino frijoles en el All-Cooker?',
    'sw' => 'Ninapikaje maharagwe kwenye All-Cooker?'
  ],
  'Kan ik banku, fufu of ugali maken?' => [
    'nl' => 'Kan ik banku of fufu maken in de Alles-Koker?',
    'en' => 'Can I make banku, fufu or ugali in the All-Cooker?',
    'fr' => 'Puis-je faire du banku ou du fufu dans le All-Cooker ?',
    'es' => '¿Puedo hacer banku o ugali en el All-Cooker?',
    'sw' => 'Naweza kupika ugali au fufu kwenye All-Cooker?'
  ],
  'Kan ik het deksel openen tijdens het koken?' => [
    'nl' => 'Mag ik het deksel openen tijdens het koken?',
    'en' => 'Can I open the lid while cooking?',
    'fr' => 'Puis-je ouvrir le couvercle pendant la cuisson ?',
    'es' => '¿Puedo abrir la tapa mientras cocino?',
    'sw' => 'Naweza kufungua mfuniko wakati wa kupika?'
  ],
  'Welke lepel gebruik ik?' => [
    'nl' => 'Welke lepel gebruik ik in de pan?',
    'en' => 'Which wooden spoon should I use?',
    'fr' => 'Quelle cuillère en bois utiliser ?',
    'es' => '¿Qué cuchara de madera uso?',
    'sw' => 'Nitumie kijiko gani cha mti?'
  ],
  'Krijg ik recepten?' => [
    'nl' => 'Krijg ik recepten bij de Alles-Koker?',
    'en' => 'Do I get recipes with the All-Cooker?',
    'fr' => 'Est-ce que je reçois des recettes ?',
    'es' => '¿Recibo recetas con el All-Cooker?',
    'sw' => 'Je, nitapata mapishi?'
  ],
  'Moet ik stoppen met houtskool of gas?' => [
    'nl' => 'Moet ik stoppen met houtskool of gas?',
    'en' => 'Do I have to stop using charcoal or gas?',
    'fr' => 'Dois-je arrêter le charbon ou le gaz ?',
    'es' => '¿Debo dejar el carbón o el gas?',
    'sw' => 'Je, niache kutumia mkaa au gesi?'
  ],
  'Smaakt het eten anders?' => [
    'nl' => 'Smaakt het eten anders uit de Alles-Koker?',
    'en' => 'Does the food taste different in the All-Cooker?',
    'fr' => 'Le goût de la nourriture est-il différent ?',
    'es' => '¿Tiene otro sabor la comida?',
    'sw' => 'Je, ladha ya chakula ni tofauti?'
  ],
  'Hoe maak ik hem schoon?' => [
    'nl' => 'Hoe maak ik de Alles-Koker schoon?',
    'en' => 'How do I clean the All-Cooker?',
    'fr' => 'Comment nettoyer le All-Cooker ?',
    'es' => '¿Cómo limpio el All-Cooker?',
    'sw' => 'Ninasafishaje All-Cooker?'
  ]
];
foreach ($kookVragen as $verwachtTitel => $perTaal) {
  foreach ($perTaal as $L => $vraag) {
    $checks++;
    $k = ak_kennis_zuinig('publiek', $vraag);
    preg_match_all('/^(?:VRAAG: |### ).*/m', $k, $m);
    $top3 = array_slice($m[0] ?? [], 0, 3);
    if (!in_array('VRAAG: ' . $verwachtTitel, $top3, true)) {
      $fouten[] = "Kookvraag ($L) mist '$verwachtTitel' in top 3 (kreeg: " . implode(' | ', $top3) . "): $vraag";
    }
  }
}

// Opdracht 131.5: PayGo-varianten passen op het vaste antwoord en noemen alle 3 redenen
$paygoVarianten = [
  ['Is dit een PayGo systeem', 'nl', ['aanbetaling', 'huurt', 'op afstand uit']],
  ['Is dit een PayGo systeem of pay as you go?', 'nl', ['aanbetaling', 'huurt', 'op afstand uit']],
  ['Do you use pay go or PayGo?', 'en', ['deposit', 'rent', 'switched off from a distance']],
  ['Is this a PayGo system?', 'en', ['deposit', 'rent', 'switched off from a distance']],
  ['Est-ce un système PayGo ?', 'fr', ['acompte', 'loues', 'distance']],
  ['¿Es un sistema PayGo?', 'es', ['pago inicial', 'alquilas', 'distancia']],
  ['Je, mnatumia PayGo?', 'sw', ['amana', 'unakodisha', 'mbali']]
];
foreach ($paygoVarianten as [$v, $L, $eisen]) {
  foreach (['ama', 'kofi'] as $coach) {
    $checks++;
    $antw = ak_vast_antwoord($v, $L, $coach);
    if ($antw === null) {
      $fouten[] = "PayGo-variant ($L, $coach) gaf null: $v";
      continue;
    }
    foreach ($eisen as $eis) {
      if (stripos($antw, $eis) === false) {
        $fouten[] = "PayGo-antwoord ($L, $coach) mist '$eis': $antw";
      }
    }
  }
}

// Opdracht 132.2: alle vragen uit kennis/ak_testvragen.json met vijf begintalen (beter dan live 347/400, geen regressie)
$tvData = json_decode((string)file_get_contents(__DIR__ . '/../kennis/ak_testvragen.json'), true);
$alleTalen = ['nl', 'en', 'fr', 'es', 'sw'];
$taalGoed = 0; $taalTot = 0;
foreach ($tvData['vragen'] as $item) {
  $verw = $item['taal'];
  foreach ($alleTalen as $startL) {
    $taalTot++;
    if (ak_tg_taal($item['vraag'], $startL) === $verw) $taalGoed++;
  }
}
$checks++;
if ($taalGoed < 352) {
  $fouten[] = "Taalherkenning op alle testvragen x 5 begintalen te laag: $taalGoed/$taalTot (moet >= 352, live is 347)";
}
foreach ($alleTalen as $startL) {
  $checks++;
  if (ak_tg_taal('Is dit een PayGo systeem of pay as you go?', $startL) !== 'nl') {
    $fouten[] = "PayGo NL-vraag faalt met begintaal $startL";
  }
  $checks++;
  if (ak_tg_taal('When is John flying to Nairobi?', $startL) !== 'en' && $startL !== 'en') {
    // Check: 'When is John flying to Nairobi?' heeft 'is' (nl/en) en 'to' (en), dus EN wint met 2 vs 1 -> altijd 'en'
    $fouten[] = "Nairobi EN-vraag faalt met begintaal $startL";
  }
  $checks++;
  if (ak_tg_taal('wat is premium', $startL) !== 'nl') {
    $fouten[] = "wat is premium NL-vraag faalt met begintaal $startL";
  }
}

// Opdracht 152 + rij 162: 4 start-up-vragen in 5 talen voor Ama en Kofi (geen beloftes over inkomen, machine blijft van het project)
$suVragen = [
  ['nl', 'Wat is een start-up?', '2 of 3', 'nog geen start-up gestart'],
  ['en', 'What is a start-up?', '2 or 3', 'No start-up has started'],
  ['fr', 'C’est quoi une start-up ?', '2 ou 3', 'Aucune start-up'],
  ['es', '¿Qué es una start-up?', '2 o 3', 'ninguna start-up'],
  ['sw', 'Start-up ni nini?', '2 au 3', 'hakuna start-up'],
  ['nl', 'Kan ik een start-up beginnen?', 'nog geen start-up gestart', 'betaalde taken'],
  ['en', 'Can I start a start-up?', 'No start-up has started', 'paid tasks'],
  ['fr', 'Puis-je lancer une start-up ?', 'Aucune start-up', 'rémunérées'],
  ['es', '¿Puedo empezar una start-up?', 'ninguna start-up', 'remuneradas'],
  ['sw', 'Naweza kuanza start-up?', 'hakuna start-up', 'malipo'],
  ['nl', 'Wat is stap 1?', 'betaalde taken', '2 of 3'],
  ['en', 'What is step 1?', 'paid tasks', '2 or 3'],
  ['fr', 'Quelle est l’étape 1 ?', 'rémunérées', '2 ou 3'],
  ['es', '¿Cuál es el paso 1?', 'remuneradas', '2 o 3'],
  ['sw', 'Hatua ya 1 ni ipi?', 'malipo', '2 au 3'],
  ['nl', 'Wie is de eigenaar van de machine?', 'project', 'onderhoud'],
  ['en', 'Who owns the machine?', 'project', 'maintenance'],
  ['fr', 'À qui appartient la machine ?', 'projet', 'entretien'],
  ['es', '¿Quién es el dueño de la máquina?', 'proyecto', 'mantenimiento'],
  ['sw', 'Nani mmiliki wa mashine?', 'mradi', 'matengenezo'],
];
foreach ($suVragen as [$tl, $vr, $e1, $e2]) {
  foreach (['ama', 'kofi'] as $coach) {
    $checks++;
    $ant = ak_vast_antwoord($vr, $tl, $coach);
    if (!is_string($ant) || stripos($ant, $e1) === false || stripos($ant, $e2) === false) {
      $fouten[] = "Start-up bot ($coach/$tl): '$vr' -> " . var_export($ant, true);
    }
    if (is_string($ant) && (stripos($ant, 'ligt nog niet vast') !== false || stripos($ant, 'vraag het john') !== false)) {
      $fouten[] = "Oude eigendomszin nog aanwezig ($coach/$tl): $ant";
    }
  }
}
foreach (['publiek', 'kofi'] as $doel) {
  $checks++;
  $kf = ak_kennis_kern($doel);
  if (stripos($kf, 'Er is nog geen start-up gestart') === false || stripos($kf, 'De machine blijft altijd van het project') === false) {
    $fouten[] = "Kernfeiten ($doel) missen start-up of eigendomsbesluit van John";
  }
}

$gem = count($lengtes) ? round(array_sum($lengtes) / count($lengtes)) : 0;
$max = count($lengtes) ? max($lengtes) : 0;

if ($fouten) {
  fwrite(STDERR, "FOUT (" . count($fouten) . " fouten op $checks checks):\n- " . implode("\n- ", $fouten) . "\n");
  exit(1);
}
echo "OK ak_zuinig_test: $checks checks geslaagd (proefvragen gem. $gem tekens, max $max tekens; taal $taalGoed/$taalTot)\n";
