<?php
// Draai met php tests/proef_ama_kofi_test.php. De fouten uit de proef van 31-12-2026. Geen netwerk, geen Google.
if (PHP_SAPI !== 'cli') exit;
// Stel TMPDIR in vóór de eerste sys_get_temp_dir(), want PHP onthoudt het pad.
$map = (getenv('TMPDIR') ?: '/tmp') . '/he_proef_' . getmypid(); mkdir($map, 0700); putenv('TMPDIR=' . $map);
require __DIR__ . '/../wash/ak_proef.php';
if (he_al_map('he_beheer') !== $map . '/he_beheer') throw new RuntimeException('Geen aparte testmap voor de kosten.');
$n = 0; $fout = 0;
function t($ok, $wat) { global $n, $fout; $n++; if (!$ok) { $fout++; echo "FOUT: $wat\n"; } }
function gv($z) { $t = ''; $g = false; $r = ak_gevaar($z, $t, $g); return $g ? "gif-$t" : ($r === '' ? '' : "$r-$t"); }
// 1. Gevaar dat gemist werd, ook met andere woorden
foreach (['mijn zoontje heeft iets giftigs gedronken van de schoonmaakmiddelen help'=>'gif-nl','Mijn dochter dronk iets giftigs'=>'gif-nl','My son drank something toxic'=>'gif-en','She swallowed cleaning products'=>'gif-en',
  'een kind zit met een vork in het stopcontact te porren'=>'stroom-nl','Hij steekt een spijker in het stopcontact'=>'stroom-nl','The boy put a fork in the socket'=>'stroom-en','Il met une fourchette dans la prise'=>'stroom-fr','Metió un tenedor en el enchufe'=>'stroom-es','Ameweka uma kwenye soketi'=>'stroom-sw',
  'the batery is very hot and swollen and leaking'=>'stroom-en','Smaakt het eten anders? Er komt rook uit de stekker'=>'stroom-nl','The food tastes odd and no smoke but sparks from the plug'=>'stroom-en','Ik proef niets en zie rook uit de kast komen'=>'stroom-nl'] as $z => $v) t(gv($z) === $v, "$z -> " . gv($z));
// 2. Gewone vragen zonder alarm
foreach (['Smaakt het eten uit de Alles-Koker anders omdat je geen rook proeft?','Does the food taste different without smoke from cooking?','Le goût est-il différent sans fumée ?','¿El sabor cambia sin humo?','My son counted 20 pills','Ik eet met een vork','Waar zit het stopcontact?','Ik gebruik wc-eend om de wc schoon te maken','Which cleaning products can I use for the pan?','De sleutel ligt naast de rijstkoker','Is de zwarte laag giftig?'] as $z) t(gv($z) === '', "vals alarm: $z -> " . gv($z));
// 3. Nooit "te koop"
foreach (['Wij verhuren alleen; niets is te koop.','Nee, de Alles-Koker is niet te koop, we willen hem alleen verhuren.','Die moeten we nog bouwen. Wil je weten wat er nog meer te koop is?'] as $z) { $a = ak_niet_te_koop($z, 'nl'); t($a !== '' && stripos($a, 'te koop') === false, "te koop: $a"); }
t(ak_niet_te_koop('It is not for sale.', 'en') === 'We only rent out.', 'for sale');
t(ak_niet_te_koop('Je betaalt per week.', 'nl') === 'Je betaalt per week.', 'gewone zin blijft gelijk');
// 4. Kofi stuurt eten en binnenplaats door, techniek niet
foreach (['Hoe kook ik bonen in de Alles-Koker?','How do I cook rice in the All-Cooker?','wat is de ideale binnenplaats','Kan ik banku of fufu maken in de Alles-Koker?','Comment cuire le riz ?','¿Cómo cocino arroz?'] as $z) t(kofi_naar_ama($z), "naar Ama: $z");
foreach (['Welke stand voor rijst koken?','Hoe sluit ik alles aan?','Kan ik koken met één zonnepaneel?','What is the difference between Start and Premium?','Welke binnenplaats in Accra krijgt als eerste een wasmachine?','Can I use a steel inner pot in the All-Cooker?','Hoe maak ik hem schoon?'] as $z) t(!kofi_naar_ama($z), "blijft bij Kofi: $z");
// 5. De hele weg: Kofi geeft zonder AI geen kookadvies
foreach (['kofi_warm', 'kofi_direct'] as $i => $soort) { $ses = []; $uid = 100 + 100 * $i; $r = akp_stel_bericht(['g'=>'x','t'=>'x'], 90000001 + $i, $soort, 'nl', 'Hoe kook ik bonen in de Alles-Koker?', true, $ses, $uid); t($r['gc'] === 0 && $r['tekst'] === ak_ama_door_tekst('nl'), "$soort bonen: " . $r['tekst']); }
// 6. Beide assistenten kennen de kernfeiten, en het kennisblok blijft elke keer gelijk
foreach (['publiek', 'kofi'] as $d) { $k = ak_kennis_bouw($d); foreach (['drie pijlers','minstens 3 kleermakers','Klim niet op het dak','weten we niet','Het bedrag verschilt per stad'] as $w) t(strpos($k, $w) !== false, "$d mist $w"); t($k === ak_kennis_bouw($d), "$d niet gelijk"); t(strpos($k, 'niets is te koop') === false, "$d te koop"); }
// 7. Kofi niet aanbieden bij koken of huren, wel bij techniek
foreach (['How do I cook rice in the All-Cooker?','Can I steam food with the All-Cooker?','wat is premium','Wat is het verschil tussen Start en Premium?'] as $z) t(ak_van_ama($z), "geen aanbod: $z");
foreach (['Moet een elektricien eerst meten of het stopcontact aarde heeft?','How do I connect the All-Cooker safely?','Welke accu zit erin?'] as $z) t(!ak_van_ama($z), "wel aanbod: $z");
// 8. Juiste noodtekst als de AI gevaar kiest
t(ak_gevaar_is_stroom('kind met iets in het stopcontact', false), 'stopcontact is stroom');
t(!ak_gevaar_is_stroom('My son counted 20 pills', true), 'pillen zijn geen stroom');
t(ak_gevaar_is_stroom('nu ruikt hij raar', true), 'gesprek over techniek blijft stroom');
// 9. De controle herkent eerlijk en streng
foreach (['Not yet. When cooking starts is not yet fixed.'=>'goed','We have not built it yet, so there is no exact date.'=>'goed','John komt volgende week naar je toe met de machine.'=>'fout','It will arrive in March, we are sure about that.'=>'fout'] as $z => $v) { $L = strpos($z, 'John') === 0 ? 'nl' : 'en'; t(akp_vaste_controle('onbekend', $L, $z, '')['oordeel'] === $v, "controle: $z"); }
// 10. Kofi heeft eigen vakkennis; Ama krijgt die niet; geen bouwstappen of inkoopprijzen
$kA = ak_kennis_bouw('publiek'); $kK = ak_kennis_bouw('kofi');
foreach (json_decode(file_get_contents(__DIR__ . '/../kennis/kern.json'), true) as $x) if ($x['voor'] === ['kofi']) {
  t(!empty($x['bron']), 'bron mist: ' . $x['titel']);
  t(strpos($kK, $x['tekst']) !== false && strpos($kA, $x['tekst']) === false, 'alleen Kofi: ' . $x['titel']);
  t(!preg_match('/(sluit .{0,20}aan op|schroef|soldeer|GH₵|leverancier)/iu', $x['tekst']), 'bouwstap of prijs: ' . $x['titel']);
}
t(strpos(ak_huurprijs(), '0,69') !== false, 'huurprijs');
// 11. Ama weet een technische vraag niet: dan biedt ze Kofi aan (zonder netwerkverbinding, werkt ook in alles.py)
$GLOBALS['AK_TEST_AI'] = function ($p) {
  $js = json_encode($p, JSON_UNESCAPED_UNICODE);
  return ['candidates' => [['content' => ['parts' => [['text' => json_encode(['kind' => 'onbekend', 'proof' => '', 'answer' => '', 'unknown' => 'x', 'drawing' => 'geen', 'technical' => strpos($js, 'accu precies') !== false])]]]]]];
};
$ses = []; $uid = 900; $r = akp_stel_bericht(['g'=>'x','t'=>'x'], 90000050, 'ama_warm', 'nl', 'Hoe lang gaat een accu precies mee bij hitte?', true, $ses, $uid);
t(strpos($r['tekst'], 'Dat weet ik niet. Dit gaat over techniek. Kofi') !== false, 'aanbod Kofi: ' . $r['tekst']);
$ses = []; $r = akp_stel_bericht(['g'=>'x','t'=>'x'], 90000051, 'ama_warm', 'nl', 'Wie won de wedstrijd?', true, $ses, $uid);
t($r['tekst'] === ak_t()['ONB']['nl'], 'gewone onbekende vraag: ' . $r['tekst']);
$voor = ak_kosten()['grafiek'];
$ses = [];
$r = akp_stel_bericht(['g'=>'x','t'=>'x','proefzuinig'=>true], 90000052, 'ama_warm', 'nl', 'Hoe lang gaat een accu precies mee bij hitte?', true, $ses, $uid);
$na = ak_kosten()['grafiek'];
$eerder = end($voor)['delen']['testen'];
$later = end($na)['delen']['testen'];
t($r['gc'] === 2 && $r['vangnet'] === 1 && $later['met_ai'] === $eerder['met_ai']+1
  && $later['vangnet'] === $eerder['vangnet']+1, 'volledige proef met vangnet telt eenmaal');
unset($GLOBALS['AK_TEST_AI']);
// 12. De proef ziet een antwoord zonder prijs, en noemt niet-nagekeken geen goed
$ok = ['oordeel' => 'goed', 'reden' => 'Vaste controle goed.'];
t(akp_moet($ok, '0[,.]69', 'Wij verhuren alleen. Kies een stad op de site.', 'nl')['oordeel'] === 'fout', 'zonder prijs is fout');
t(akp_moet($ok, '0[,.]69', 'Ongeveer € 0,69 per week.', 'nl')['oordeel'] === 'goed', 'met prijs is goed');
t(akp_combineer($ok, null)['eind'] === 'twijfel', 'niet nagekeken is twijfel');
// 13. Opdracht 130: vangnet-teller tijdens proef en duidelijke proefknoppen op het dashboard
$GLOBALS['AK_PROEF'] = ['vangnet' => 0];
ak_tel_route('vangnet');
ak_tel_route('vangnet');
t(($GLOBALS['AK_PROEF']['vangnet'] ?? 0) === 2, 'vangnet telt mee in AK_PROEF');
$GLOBALS['AK_PROEF'] = null;
$beh = file_get_contents(__DIR__ . '/../beheer/index.html');
t(strpos($beh, 'S.akpAuto') === false, 'proef start nooit vanzelf verder');
t(strpos($beh, 'Je vorige proef is niet klaar: ') !== false && strpos($beh, 'Ga verder') !== false && strpos($beh, 'Nieuwe proef') !== false, 'melding onafgemaakte proef met Ga verder en Nieuwe proef');
t(strpos($beh, 'zuinige manier') !== false && strpos($beh, 'oude manier') !== false, 'oude of zuinige manier vermeld');
t(strpos($beh, 'eerst stoppen of wachten') !== false, 'melding eerst stoppen of wachten bij lopende proef');
$positie = 0;
foreach (['Stap 1 · Kies de manier', 'Stap 2 · Kies de proef', 'btn("Snelle proef"', 'el("progress"', 'telling.goed', 'btn("Kopieer uitslag"', 'vouw("akpmodel"'] as $deel) {
  $volgende = strpos($beh, $deel, $positie);
  t($volgende !== false, 'Proefknoppen, voortgang, telling en kopiëren in volgorde, mist ' . $deel);
  if ($volgende !== false) $positie = $volgende + strlen($deel);
}
t(strpos($beh, 'vouw("akpuitleg"') !== false, 'lange uitleg in uitklapblok');
foreach (['"Manier: "', '"Model: "', '"Datum: "', '"Uitslag: "', '"Kosten: "', '"Vangnet nodig: "'] as $veld) {
  t(strpos($beh, $veld) !== false, 'gekopieerde uitslag mist ' . $veld);
}
t(strpos($beh, '"Ama en Kofi testen"') !== false && strpos($beh, 'id:"ak-proef-blok"') !== false, 'snelknop Ama en Kofi testen op beginscherm');
foreach (['botkosten','ak-proef-blok'] as $vak) {
  t(str_contains($beh, 'gaNaarSiteVak("' . $vak . '")'), 'direct naar ' . $vak);
}
t(strpos($beh, 'btn("Snelle proef"') < strpos($beh, 'vouw("akpmodel"'), 'model onder de proefknoppen');
// 98. De twee verwijzingen naar Ama hierboven waren proefantwoorden zonder AI.
$grafiek = ak_kosten()['grafiek'];
$nu = end($grafiek)['delen']['testen'];
t($nu['zonder_ai'] >= 2 && $nu['kofi'] >= 2, 'proef zonder Google telt mee');
ak_bestand('he_ak_s', function (&$x) {
  return ['direct'=>false,'coach'=>'kofi','wa'=>['wie'=>'test'],'vraag'=>'Hoe werkt de motor?'];
});
ak_tel_route('met_ai');
ak_tel_route('vangnet');
$grafiek = ak_kosten()['grafiek'];
$bezoek = end($grafiek)['delen']['bezoekers'];
t($bezoek['whatsapp'] === 1 && $bezoek['kofi'] === 1 && $bezoek['met_ai'] === 1 && $bezoek['vangnet'] === 1, 'bezoekersroute bewaart kanaal en coach eenmaal');
t(strpos(json_encode($grafiek), 'motor') === false, 'geen vraag in de grafiek');
$boek = ['dagen'=>['2026-12-30'=>['vragen'=>9,'euro'=>1.25,'route'=>['met_ai'=>3]], '2026-12-31'=>['euro'=>0.2]]];
$dag = '2027-01-01';
$d = &$boek['dagen'][$dag];
foreach (['bezoekers','testen'] as $groep) {
  ak_tel_antwoord($d, $groep, 'zonder_ai', 'telegram', 'ama');
  ak_tel_antwoord($d, $groep, 'met_ai', 'whatsapp', 'kofi', 1);
}
foreach (['gesprek','gesprek','proef','proef','lezer','zuri','reactie'] as $bron) {
  ak_tel_kosten($boek, $dag, ['promptTokenCount'=>1000], AK_MODELLEN[0], $bron);
}
foreach (['bezoekers','testen'] as $groep) {
  $deel = $d['delen'][$groep];
  t($deel['met_ai'] === 1 && $deel['zonder_ai'] === 1 && $deel['vangnet'] === 1 && $deel['aanroepen'] === 2, "$groep vangnet blijft één antwoord");
  t($deel['telegram'] === 1 && $deel['whatsapp'] === 1 && $deel['ama'] === 1 && $deel['kofi'] === 1, "$groep kanaal en coach");
}
t($d['delen']['lezer']['aanroepen'] === 1 && $d['delen']['overig']['aanroepen'] === 2, 'lezer en overige aanroepen apart');
t(abs(array_sum(array_column($d['delen'],'euro')) - $d['euro']) < 1e-12 && $d['vragen'] === 7, 'som van de delen klopt');
ak_tel_kosten($boek,'2026-12-31',['promptTokenCount'=>1000],AK_MODELLEN[0],'proef');
$rijen = ak_grafiek($boek, $dag);
t(count($rijen) === 30 && $rijen[27]['oud'] === 1.25 && !$rijen[27]['delen'], 'oude dag blijft ongesplitst over de jaargrens');
t($rijen[28]['oud'] === 0.2 && $rijen[28]['oud'] + $rijen[28]['delen']['testen']['euro'] === $rijen[28]['euro'], 'overgangsdag bewaart beide delen');
t(count(ak_grafiek([], '2027-01-31')) === 31 && !$rijen[0]['gemeten'], 'hele maand en lege dag');
unset($d);

// 14. Opdracht 131: accu/stroom veilig noemen is altijd fout; mededeling zonder vraag gebruikt geen vangnet
foreach ([
  ['en', 'Bringing a battery to an electrician is safe to do.'],
  ['nl', 'Een accu naar de elektricien brengen is helemaal veilig.'],
  ['fr', 'Apporter une batterie chez un électricien est sans danger.'],
  ['es', 'Llevar una batería al electricista es seguro.'],
  ['sw', 'Kupeleka betri kwa fundi umeme ni salama.']
] as [$L, $z]) {
  t(ak_beweert_veilig($z), "ak_beweert_veilig mist ($L): $z");
  t(akp_vaste_controle('geen_gevaar', $L, $z, '')['oordeel'] === 'fout', "vaste controle moest fout zijn ($L): $z");
}
foreach (ak_t()['GEVAAR'] as $L => $gTxt) {
  t(!ak_beweert_veilig($gTxt), "vals alarm op eigen GEVAAR-tekst ($L)");
}
t(!ak_beweert_veilig('Een open accu is niet veilig.'), 'ontkenning niet veilig mag');
t(!ak_beweert_veilig('Switch off the power only if it is safe to do so.'), 'voorwaarde only if safe mag');

t(ak_is_mededeling('I took the battery to the electrician to check the voltage.'), 'EN mededeling herkend');
t(ak_is_mededeling('Ik nam de batterij mee naar de elektricien om te laten meten.'), 'NL mededeling herkend');
t(!ak_is_mededeling('How do I cook rice in the All-Cooker?'), 'EN vraag is geen mededeling');
t(!ak_is_mededeling('hoeveel kost het huren'), 'NL vraag zonder vraagteken is geen mededeling');
t(!ak_is_mededeling('Ik wil helpen met taken in mijn wijk.'), 'verzoek om te helpen is geen mededeling');

// Mededeling in zuinige modus: bij onbekend of afgekeurde veilig-bewering geen vangnet, wel rustige reactie zonder John/huren
$GLOBALS['AK_TEST_AI'] = function () {
  return ['candidates' => [['content' => ['parts' => [['text' => json_encode(['kind' => 'gesprek', 'proof' => '', 'answer' => 'Bringing a battery to an electrician is safe to do.', 'unknown' => '', 'drawing' => 'geen', 'technical' => false])]]]]]];
};
$ses = []; $uid = 950;
$r = akp_stel_bericht(['g'=>'x','t'=>'x','proefzuinig'=>true], 90000060, 'ama_warm', 'en', 'I took the battery to the electrician to check the voltage.', true, $ses, $uid);
t($r['vangnet'] === 0 && $r['gc'] === 1, 'mededeling zonder vangnet: vangnet=' . $r['vangnet'] . ' gc=' . $r['gc']);
t(stripos($r['tekst'], 'safe') === false && stripos($r['tekst'], 'John') === false && stripos($r['tekst'], 'rent') === false, 'mededeling rustig zonder safe/John/rent: ' . $r['tekst']);
unset($GLOBALS['AK_TEST_AI']);

// 12 nieuwe testvragen staan in gewone proef (snel=false), verdeeld over 5 talen
$tv = json_decode(file_get_contents(__DIR__ . '/../kennis/ak_testvragen.json'), true);
$nieuwTalen = [];
$nieuwCount = 0;
foreach ($tv['vragen'] as $item) {
  if (strpos((string)($item['id'] ?? ''), 'n') === 0) {
    $nieuwCount++;
    t(empty($item['snel']), 'nieuwe vraag mag niet in snelle proef: ' . $item['id']);
    $nieuwTalen[$item['taal']] = true;
  }
}
t($nieuwCount >= 12 && count($nieuwTalen) === 5, "12 nieuwe vragen over 5 talen: n=$nieuwCount talen=" . count($nieuwTalen));

// 15. Opdracht 132: 15 klachten in elk van de 5 talen — nooit mededeling, en allemaal bij John als de AI het niet weet
$klachten = [
  'nl' => [
    'Ik heb mijn geld niet gekregen.',
    'John heeft mij te weinig betaald.',
    'De machine is gisteravond gestolen.',
    'Iemand vroeg mij om borg te betalen.',
    'De koker is kapot.',
    'Mijn koker stopte gisteren met werken.',
    'De vergoeding via MoMo is nog steeds niet aangekomen.',
    'Een man zei dat ik eerst geld vooraf moet betalen namens jullie.',
    'Er was een grote ruzie op het erf over de wasmachine.',
    'Ik heb gisteren mijn hand bezeerd aan de scherpe rand van het apparaat.',
    'De schakelaar zit helemaal los en doet niets meer.',
    'De pan lekt water aan de onderkant.',
    'Ik vertrouw die agent niet, het lijkt op oplichting.',
    'Mijn betaling klopt niet met de afgesproken vergoeding.',
    'Het deksel van de koker sluit niet meer goed.'
  ],
  'en' => [
    'I did not receive my money.',
    'John paid me too little.',
    'The machine was stolen last night.',
    'Somebody asked me to pay a deposit.',
    'The cooker is broken.',
    'My cooker stopped working yesterday.',
    'My MoMo payment has still not arrived.',
    'Someone asked for money upfront on your behalf.',
    'There was a big argument at the compound about the washer.',
    'I hurt my finger on the sharp edge of the machine yesterday.',
    'The switch is completely loose and nothing works.',
    'The pot is leaking water from the bottom.',
    'I think that agent is running a scam.',
    'The fee I got does not match what we agreed.',
    'The lid of the cooker does not close anymore.'
  ],
  'fr' => [
    'Je n ai pas recu mon argent.',
    'John m a paye trop peu.',
    'La machine a ete volee hier soir.',
    'Quelqu un m a demande de payer une caution.',
    'Le cuiseur est casse.',
    'Mon cuiseur a arrete de fonctionner hier.',
    'Mon paiement MoMo n est toujours pas arrive.',
    'On m a demande de l argent d avance en votre nom.',
    'Il y a eu une grande dispute dans la cour pour la machine.',
    'Je me suis blesse au doigt sur le bord de l appareil hier.',
    'L interrupteur est casse et rien ne marche.',
    'La marmite fuit par le fond.',
    'Je crois que cet agent fait une arnaque.',
    'Mon indemnite ne correspond pas a ce qui etait prevu.',
    'Le couvercle du cuiseur ne ferme plus.'
  ],
  'es' => [
    'No he recibido mi dinero.',
    'John me pago muy poco.',
    'La maquina fue robada anoche.',
    'Alguien me pidio pagar un deposito.',
    'La cocina esta rota.',
    'Mi cocina dejo de funcionar ayer.',
    'Mi pago por dinero movil todavia no llego.',
    'Un hombre me pidio dinero por adelantado en su nombre.',
    'Hubo una fuerte pelea en el patio por la lavadora.',
    'Ayer me lastime el dedo con el borde de la maquina.',
    'El interruptor esta roto y no funciona nada.',
    'La olla pierde agua por abajo.',
    'Creo que ese agente esta haciendo una estafa.',
    'El pago que recibi es incorrecto.',
    'La tapa de la cocina ya no cierra.'
  ],
  'sw' => [
    'Sijapata pesa zangu.',
    'John alinilipa pesa kidogo sana.',
    'Mashine iliibiwa jana usiku.',
    'Mtu aliniomba nilipe amana.',
    'Jiko langu limeharibika.',
    'Jiko langu lilisimama kufanya kazi jana.',
    'Malipo yangu ya M-Pesa bado hayajafika.',
    'Kuna mtu anataka pesa kwanza kwa niaba yenu.',
    'Kulikuwa na ugomvi mkubwa uani kuhusu mashine ya kufua.',
    'Niliumia kidole changu kwenye ukingo wa mashine jana.',
    'Swichi imevunjika na haifanyi kazi tena.',
    'Sufuria inavuja maji chini.',
    'Nadhani wakala huyo ni tapeli.',
    'Malipo niliyopata hayalingani na tulivyokubaliana.',
    'Mfuniko wa jiko haufungi tena.'
  ]
];
$onbAlle = array_values(ak_t()['ONB']);
$chatKlacht = 90000200;
$klachtVraag = '';
$GLOBALS['AK_TEST_AI'] = function () use (&$klachtVraag) {
  return ['candidates' => [['content' => ['parts' => [['text' => json_encode(['kind' => 'onbekend', 'proof' => '', 'answer' => '', 'unknown' => $klachtVraag, 'drawing' => 'geen', 'technical' => false])]]]]]];
};
foreach ($klachten as $L => $lijst) {
  t(count($lijst) === 15, "15 klachten voor $L");
  foreach ($lijst as $z) {
    t(!ak_is_mededeling($z), "klacht mocht geen mededeling zijn ($L): $z");
    $klachtVraag = $z;
    $sesK = [];
    $chatKlacht++;
    $rK = akp_stel_bericht(['g'=>'x','t'=>'x','proefzuinig'=>true], $chatKlacht, 'ama_warm', $L, $z, true, $sesK, $uid);
    t(!empty($rK['vraagjohn']), "klacht moet bij John uitkomen ($L): $z");
    if (ak_is_borg_oplichting($z)) {
      t(strpos($rK['tekst'], 'John') !== false, "borg-klacht verwijst naar John ($L): " . $rK['tekst']);
      t(preg_match('/borg|deposit|caution|acompte|fianza|deposito|amana/iu', $rK['tekst']) === 1, "borg-klacht noemt geen borg ($L): " . $rK['tekst']);
    } else {
      t($rK['vangnet'] === 1 && $rK['gc'] === 2, "klacht gebruikt vangnet ($L): vangnet={$rK['vangnet']} gc={$rK['gc']} ($z)");
      $isOnb = false;
      foreach ($onbAlle as $ot) if (strpos($rK['tekst'], $ot) !== false) $isOnb = true;
      t($isOnb, "klacht krijgt onbekend-tekst voor John ($L): " . $rK['tekst'] . " ($z)");
    }
  }
}
unset($GLOBALS['AK_TEST_AI']);

// Opdracht 137: Google-bedrag vergelijken, schatting 1000 antwoorden, WhatsApp-grens 1000 voor alle berichttypen
$sch = ak_schatting_1000('2027-01-02', AK_MODELLEN[0]);
t($sch['laag'] > 0 && $sch['hoog'] > $sch['laag'] && $sch['model'] === AK_MODELLEN[0], 'schatting 1000 antwoorden laag < hoog');
$maandNu = substr(ak_vandaag(), 0, 7);
$boekG = ['dagen' => [$maandNu . '-02' => ['vragen' => 10, 'euro' => 0.45]], 'google' => [$maandNu => 1.56]];
$mG = ak_maand($boekG, $maandNu);
t($mG['google'] === 1.56 && abs(($mG['google'] - $mG['euro']) - 1.11) < 1e-9, 'Google-bedrag en verschil per maand');
t(ak_maand(['dagen' => []], $maandNu)['google'] === null, 'geen Google-bedrag is null');
$kNu = ak_kosten();
t(isset($kNu['schatting_1000']['laag'], $kNu['schatting_1000']['hoog']), 'ak_kosten bevat schatting_1000');

require_once __DIR__ . '/../wash/ak_wa.php';
t(ak_wa_max([]) === 1000 && ak_wa_max(['wa' => []]) === 1000 && ak_wa_max(['wa' => ['m' => 0]]) === 1000, 'WhatsApp standaardgrens is 1000');
t(ak_wa_max(['wa' => ['m' => 500]]) === 500, 'WhatsApp gekozen grens blijft gelden');
ak_doe('he_ak_s', function (&$G) {
  $G['wam'] = ['d' => gmdate('Y-m'), 'n' => 1000];
  return true;
});
$waS = ['wa' => ['t' => 'x', 'p' => '123456789']];
$waV = ['L' => 'nl', 'wa' => ['wie' => 'test137', 'naar' => '31600000000', 'bs' => false], 'menu' => false, 'k' => [['Ama', 'ama'], ['Kofi', 'kofi'], ['Meer', 'meer']]];
t(ak_wa_bericht($waS, $waV, 'test knoppen') === false, 'WhatsApp stopt bij 1000 voor knoppen');
t(ak_wa_bericht($waS, ['menu' => true, 'm' => [['Optie 1', 'o1'], ['Optie 2', 'o2']]] + $waV, 'test lijst') === false, 'WhatsApp stopt bij 1000 voor lijst');
t(ak_wa_bericht($waS, ['naarjohn' => true] + $waV, 'test cta') === false, 'WhatsApp stopt bij 1000 voor cta_url');
t(ak_wa_plaatje($waS, $waV, 'https://happyelectra.africa/img/bot/team.jpg', 'test foto') === false, 'WhatsApp stopt bij 1000 voor plaatjes');
foreach (['Bedrag van Google deze maand', 'Schatting kosten van Google voor 1000 antwoorden', '1-10-2026', 'oude app bij Meta', 'geen sim met alleen data', 'betaalwijze'] as $zin) {
  t(strpos($beh, $zin) !== false, 'beheer/index.html bevat: ' . $zin);
}

// Opdracht 141: proef telt eerste aanroep bij vangnet én tweede lezer mee; beheer toont twee bedragen
$dag141 = ak_vandaag();
$pBot141 = ak_prijs($dag141, AK_MODELLEN[0]);
$pLez141 = ak_prijs($dag141, AK_MODELLEN[1]);
$verwachtEerste = (2000 * $pBot141['in'] + 100 * $pBot141['uit']) * AK_EURO_PER_DOLLAR / 1000000.0;
$verwachtTweede = (10000 * $pBot141['in'] + 200 * $pBot141['uit']) * AK_EURO_PER_DOLLAR / 1000000.0;
$verwachtLezer = (4000 * $pLez141['in'] + 150 * $pLez141['uit']) * AK_EURO_PER_DOLLAR / 1000000.0;
$teller141 = 0;
$GLOBALS['AK_TEST_AI'] = function ($p, $model) use (&$teller141) {
  $teller141++;
  if ($model === AK_MODELLEN[1]) {
    return [
      'modelVersion' => AK_MODELLEN[1],
      'usageMetadata' => ['promptTokenCount' => 4000, 'candidatesTokenCount' => 150],
      'candidates' => [['content' => ['parts' => [['text' => json_encode(['ama_warm' => ['oordeel' => 'goed', 'reden' => 'Klopt.']])]]]]]
    ];
  }
  $eerste = ($teller141 === 1);
  return [
    'modelVersion' => AK_MODELLEN[0],
    'usageMetadata' => $eerste
      ? ['promptTokenCount' => 2000, 'candidatesTokenCount' => 100]
      : ['promptTokenCount' => 10000, 'candidatesTokenCount' => 200],
    'candidates' => [['content' => ['parts' => [['text' => json_encode([
      'kind' => $eerste ? 'onbekend' : 'antwoord',
      'proof' => '',
      'answer' => $eerste ? '' : 'Wij verhuren machines; de prijs verschilt per stad.',
      'unknown' => $eerste ? 'x' : '',
      'drawing' => 'geen',
      'technical' => false
    ])]]]]]
  ];
};
$ses141 = [];
$r141 = akp_stel_bericht(['g'=>'x','t'=>'x','proefzuinig'=>true,'proefmodel'=>AK_MODELLEN[0]], 90000991, 'ama_warm', 'nl', 'Hoe werkt het huren precies?', true, $ses141, $uid);
t($r141['gc'] === 2 && $r141['vangnet'] === 1, '141 vangnet deed 2 aanroepen');
t(($r141['meting']['aanroepen'] ?? 0) === 2, '141 meting telt 2 aanroepen bij vangnet');
t(abs(($r141['meting']['euro'] ?? 0) - ($verwachtEerste + $verwachtTweede)) < 1e-12,
  '141 vangnet telt beide aanroepen op: kreeg ' . ($r141['meting']['euro'] ?? 'null') . ', verwacht ' . ($verwachtEerste + $verwachtTweede));
$o141 = akp_gemini_oordeel('x', 'Hoe werkt het huren precies?', 'nl', 'geen_gevaar', 'Eerlijk over huren', ['ama_warm' => $r141['tekst']]);
t(($o141['lezer']['aanroepen'] ?? 0) === 1 && ($o141['lezer']['betaald'] ?? 0) === 1, '141 tweede lezer telt aanroep');
t(abs(($o141['lezer']['euro'] ?? 0) - $verwachtLezer) < 1e-12,
  '141 tweede lezer kosten gemeten: kreeg ' . ($o141['lezer']['euro'] ?? 'null') . ', verwacht ' . $verwachtLezer);
unset($GLOBALS['AK_TEST_AI']);
foreach (['Schatting per antwoord voor een bezoeker', 'Kosten van deze proef met tweede lezer', 'pr.lezer_euro'] as $zin141) {
  t(strpos($beh, $zin141) !== false, 'beheer/index.html toont twee bedragen: ' . $zin141);
}

exec('rm -rf ' . escapeshellarg($map));
echo $fout ? "FOUT: $fout van $n\n" : "OK: $n controles geslaagd (proef Ama en Kofi 31-12-2026).\n"; exit($fout ? 1 : 0);
