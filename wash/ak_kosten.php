<?php
// Schatting 28-12-2026. Gemini 3 Flash Preview, USD per miljoen tokens.
// https://ai.google.dev/gemini-api/docs/pricing — flash-latest kan veranderen.
// Rekenkoers, geen dagkoers. Bewaar de kosten per dag zodat latere tarieven alleen nieuwe vragen treffen.
const AK_PRIJS = ['datum'=>'28-12-2026', 'in'=>0.50, 'korting'=>0.05, 'uit'=>3.00, 'euroPerDollar'=>0.90];

function ak_vandaag() {
  return (new DateTimeImmutable('now', new DateTimeZone('Europe/Amsterdam')))->format('Y-m-d');
}

function ak_tel_kosten(&$boek, $dag, $u) {
  $in = max(0, (int)($u['promptTokenCount'] ?? 0));
  $korting = min($in, max(0, (int)($u['cachedContentTokenCount'] ?? 0)));
  $uit = max(0,(int)($u['candidatesTokenCount'] ?? 0)) + max(0,(int)($u['thoughtsTokenCount'] ?? 0));
  if (!$in && !$uit) return;
  $p = AK_PRIJS;
  $euro = (($in-$korting)*$p['in'] + $korting*$p['korting'] + $uit*$p['uit'])*$p['euroPerDollar']/1000000;
  foreach (['vragen'=>1,'in'=>$in,'korting'=>$korting,'uit'=>$uit,'euro'=>$euro] as $veld=>$aantal) {
    $boek['dagen'][$dag][$veld] = ($boek['dagen'][$dag][$veld] ?? 0) + $aantal;
  }
}

function ak_maand($boek, $maand) {
  $n = 0; $euro = 0;
  foreach ($boek['dagen'] ?? [] as $dag=>$d) {
    if (substr($dag,0,7) !== $maand) continue;
    $n += $d['vragen'];
    $euro += $d['euro'];
  }
  return ['maand'=>$maand, 'vragen'=>$n, 'euro'=>$euro, 'cent'=>$n ? 100*$euro/$n : null,
          'grens'=>$boek['grens'] ?? 15, 'datum'=>AK_PRIJS['datum']];
}

function ak_kosten() {
  $pad = he_al_map('he_beheer').'/he_ak_kosten.json';
  $boek = is_file($pad) ? json_decode((string)@file_get_contents($pad), true) : [];
  return is_array($boek) ? ak_maand($boek, substr(ak_vandaag(),0,7)) : null;
}

function ak_kosten_alarm($k) {
  if (!$k || $k['euro'] <= $k['grens']) return;
  he_alarm('ak_kosten_'.$k['maand'], 'Ama en Kofi kosten deze maand naar schatting € ' .
    number_format($k['euro'],2,',','.') . '. Je waarschuwing staat op € ' .
    number_format($k['grens'],2,',','.') . '.', 32*86400);
}
