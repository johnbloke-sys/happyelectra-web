<?php
/* Startcode van de site naar Ama en Kofi (John 25-12-2026): /start 1-nl-kumasi-bezoek-271
   Alleen versie, taal, stad, taak en vraagnummer. Alles wat niet op de vaste lijst staat, gooien we weg.
   Nooit een naam, nummer, bezoekerscode of antwoord. De hele uitleg (computer, Google, 18 jaar) blijft bovenaan staan. */
function ak_start($vraag, &$G, &$S, $chat) {
  if (!preg_match('~^/start\s+1-([a-z]{2})-([a-z]{1,12})-([a-z]{3,8})-(\d{1,3})(?:_(\d))?$~D', $vraag, $m)) return null;
  if (!in_array($m[1], ['nl', 'en', 'fr', 'es', 'sw'], true)) return null;
  $S['taal'] = $m[1]; $S['h'] = []; unset($S['tk'], $S['oe'], $S['rk']);
  $A = new AkGesprek($G, $S, $m[1], $chat, '');
  $q = (float)($m[4] . (isset($m[5]) && $m[5] !== '' ? '.' . $m[5] : '')); $n = null; // welke stap van de taak past bij de vraag
  if ($m[3] === 'tip' && $q >= 300 && $q <= 308) $n = $q < 301 ? 0 : ($q < 308 ? 1 : 2);
  if ($m[3] === 'bezoek' && $q >= 267 && $q <= 274) $n = $q < 268 ? 0 : ($q < 273 ? 1 : 2);
  if (!empty($S['tg']) && in_array($m[3],['was','prijs','pan'],true)) $n=0;
  if ($m[3] === 'foto') $n = 0;
  if (!empty($S['tg'])) $S['c']='ama';
  $hoi = $A->uit('hoi')['tekst'];
  if (!empty($S['tg']) && $m[3]==='kofi') {
    $S['c']='kofi';
    return $A->stuur($hoi."\n\n".ak_tg('intro',$m[1]));
  } if ($n === null) return $A->uit('hoi');
  $S['tk'] = ['i' => $m[3], 'n' => $n]; $x = $A->inTaak(); if (!$x || !isset($x['s'][$n])) { unset($S['tk']); return $A->uit('hoi'); }
  $r = $A->stap(); $r['tekst'] = $hoi . "\n\n" . $r['tekst']; return $r;
}
