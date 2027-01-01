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
foreach (['publiek', 'kofi'] as $d) { $k = ak_kennis_bouw($d); foreach (['drie pijlers','minstens 3 kleermakers','Klim niet op het dak','weten we niet','per teil (ongeveer'] as $w) t(strpos($k, $w) !== false, "$d mist $w"); t($k === ak_kennis_bouw($d), "$d niet gelijk"); t(strpos($k, 'niets is te koop') === false, "$d te koop"); }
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
t(strpos($beh, 'Stap 1 · Kies de manier') !== false && strpos($beh, 'Stap 2 · Kies de proef') !== false && strpos($beh, 'Stap 3 · Kopieer de uitslag') !== false, 'volgorde in drie stappen');
t(strpos($beh, 'vouw("akpuitleg"') !== false, 'lange uitleg in uitklapblok');
foreach (['"Manier: "', '"Model: "', '"Datum: "', '"Uitslag: "', '"Kosten: "', '"Vangnet nodig: "'] as $veld) {
  t(strpos($beh, $veld) !== false, 'gekopieerde uitslag mist ' . $veld);
}
t(strpos($beh, '"Ama en Kofi testen"') !== false && strpos($beh, 'id:"ak-proef-blok"') !== false, 'snelknop Ama en Kofi testen op beginscherm');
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
exec('rm -rf ' . escapeshellarg($map));
echo $fout ? "FOUT: $fout van $n\n" : "OK: $n controles geslaagd (proef Ama en Kofi 31-12-2026).\n"; exit($fout ? 1 : 0);
