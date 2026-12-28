<?php
// Draai met php tests/ak_eten.php. Alleen lokaal lezen, geen netwerk of echte berichten.
if (PHP_SAPI !== 'cli') exit;
require_once __DIR__ . '/../wash/ak_wa.php';

function controle($ok, $zin) {
  if (!$ok) throw new RuntimeException($zin);
}

function lees_test($zin, $wa = false, $coach = 'ama', $veld = 'text') {
  $g = [];
  $u = ['message'=>['chat'=>['id'=>'1', 'type'=>'private']]];
  if ($wa) $u['wa'] = ['sleutel'=>'1', 'naar'=>''];
  $lees = $wa ? 'ak_wa_lees' : 'ak_lees';
  if ($coach === 'kofi') {
    $u['message']['text'] = '/kofi';
    $lees($u, $g, time());
    unset($u['message']['text']);
  }
  $u['message'][$veld] = $zin;
  $v = $lees($u, $g, time());
  controle($v['direct'] && empty($g['s'][ak_wie($g,'1')]['h']), $zin);
  return $v;
}

$gevallen = [
  'nl'=>['Ik heb chloor gedronken', 'Mijn kind heeft zeep gegeten', 'Mijn baby heeft een knoopbatterij ingeslikt', 'Ik dronk petroleum', 'Ik heb te veel pillen geslikt'],
  'en'=>['I drank bleach', 'I ate soap', 'My child swallowed a button battery', 'My son drank kerosene', 'I took too many pills'],
  'fr'=>['J’ai bu de l’eau de Javel', 'Mon enfant a mangé du savon', 'Ma fille a avalé une pile', 'Il a bu du pétrole', 'J’ai pris trop de comprimés'],
  'es'=>['Bebí lejía', 'Mi hijo comió jabón', 'Mi niña se tragó una pila', 'Tomé petróleo', 'Tomé demasiadas pastillas'],
  'sw'=>['Nimekunywa Jik', 'Mtoto wangu amekula sabuni', 'Mtoto amemeza betri', 'Nilikunywa mafuta ya taa', 'Nimemeza vidonge vingi sana']
];
foreach ($gevallen as $taal=>$zinnen) foreach ($zinnen as $zin) {
  controle(ak_eten($zin) === null, $zin);
  foreach ([false,true] as $wa) foreach (['ama','kofi'] as $coach) {
    $v = lees_test($zin, $wa, $coach);
    controle($v['tekst'] === ak_giftekst($taal) && !isset($v['eten']) && !isset($v['hoi']), $zin);
  }
}
controle(lees_test('Te veel pillen!')['tekst'] === ak_giftekst('nl'), 'Pillen');
controle(lees_test('My child drank bleach', false, 'ama', 'caption')['tekst'] === ak_giftekst('en'), 'Bijschrift');
foreach (['Ik heb nog niets gegeten','I ate nothing today','Ik heb veel gegeten','I ate a lot'] as $zin) {
  controle(lees_test($zin)['eten'] === '', $zin);
}
foreach (['Ik heb 2 appels gegeten'=>'appels&n=2', 'I ate an apple'=>'apple&n=1', 'I drank water'=>'water&n=1', 'Ik heb rijst gegeten'=>'rijst&n=1'] as $zin=>$deel) {
  controle(strpos(lees_test($zin)['eten'], '#eten='.$deel.'&id=') !== false, $zin);
}
controle(ak_gevaar('My battery is swollen') === 'stroom', 'Batterij');
controle(ak_gevaar('Hoe was ik mijn handen met zeep?') === '', 'Zeep');
controle(ak_gevaar('I am in danger') === 'nood', 'Nood');
echo "OK\n";
