<?php
// Standaardtarieven voor tekst, USD per miljoen tokens vanaf onze eerste meting.
// https://aistudio.google.com/docs/pricing (nagekeken 28-12-2026).
const AK_MODELLEN = ['gemini-3.5-flash-lite', 'gemini-3.8-flash'];
const AK_PROEF_MODELLEN = ['gemini-3.5-flash-lite', 'gemini-3.8-flash', 'gemini-3.1-flash-lite', 'gemini-2.5-flash-lite'];
const AK_TARIEVEN = [
  '2026-12-28' => [
    AK_MODELLEN[0] => ['in'=>0.30,'korting'=>0.03,'uit'=>2.50],
    AK_MODELLEN[1] => ['in'=>0.75,'korting'=>0.075,'uit'=>3.75],
    'gemini-3.1-flash-lite' => ['in'=>0.25,'korting'=>0.025,'uit'=>1.50],
    'gemini-2.5-flash-lite' => ['in'=>0.10,'korting'=>0.01,'uit'=>0.40]
  ],
  '2027-01-01' => [
    AK_MODELLEN[1] => ['in'=>1.50,'korting'=>0.15,'uit'=>7.50]
  ]
];
const AK_EURO_PER_DOLLAR = 0.90;

function ak_model() {
  $model = ak_stand()['model'] ?? null;
  return in_array($model, AK_MODELLEN, true) ? $model : AK_MODELLEN[0];
}

function ak_prijs($dag, $model) {
  $prijzen = array_values(AK_TARIEVEN)[0];
  foreach (AK_TARIEVEN as $vanaf=>$wijziging) {
    if ($dag < $vanaf) break;
    $prijzen = array_replace($prijzen, $wijziging);
  }
  // Het tweede model heeft op beide datums de hoogste tarieven.
  return $prijzen[$model] ?? $prijzen[AK_MODELLEN[1]];
}

function ak_map() { $d = he_al_map('he_beheer'); if (!is_dir($d)) @mkdir($d, 0700, true); return $d; }
function ak_bestand($naam, $doe) {
  $p = ak_map() . '/' . $naam . '.json'; $l = @fopen(ak_map() . '/' . $naam . '.lock', 'c'); if (!$l || !flock($l, LOCK_EX)) return null;
  $x = is_file($p) ? json_decode((string)@file_get_contents($p), true) : []; if (!is_array($x)) { flock($l, LOCK_UN); return null; }
  $oud = json_encode($x); $r = $doe($x); $js = json_encode($x, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
  if ($js !== $oud) { $t = $p . '.nieuw'; if (@file_put_contents($t, $js) !== strlen($js) || !@chmod($t, 0600) || !@rename($t, $p)) { @unlink($t); $r = null; } }
  flock($l, LOCK_UN); fclose($l); return $r;
}
function ak_vandaag() {
  return (new DateTimeImmutable('now', new DateTimeZone('Europe/Amsterdam')))->format('Y-m-d');
}

function ak_tel_kosten(&$boek, $dag, $u, $model, $bron='gesprek') {
  $in = max(0, (int)($u['promptTokenCount'] ?? 0));
  $korting = min($in, max(0, (int)($u['cachedContentTokenCount'] ?? 0)));
  $uit = max(0,(int)($u['candidatesTokenCount'] ?? 0)) + max(0,(int)($u['thoughtsTokenCount'] ?? 0));
  if (!$in && !$uit) return;
  $p = ak_prijs($dag, $model);
  $euro = (($in-$korting)*$p['in'] + $korting*$p['korting'] + $uit*$p['uit'])*AK_EURO_PER_DOLLAR/1000000;
  $d = &$boek['dagen'][$dag];
  if ($bron === 'gesprek') $d['laatste'] = $model;
  $d['modellen'][$model] = ($d['modellen'][$model] ?? 0) + 1;
  foreach (['vragen'=>1,'in'=>$in,'korting'=>$korting,'uit'=>$uit,'euro'=>$euro] as $veld=>$aantal) {
    $boek['dagen'][$dag][$veld] = ($boek['dagen'][$dag][$veld] ?? 0) + $aantal;
  }
  if ($bron === 'zuri' || $bron === 'zuri_proef') {
    foreach (['vragen'=>1,'in'=>$in,'korting'=>$korting,'uit'=>$uit,'euro'=>$euro] as $veld=>$aantal) {
      $boek['zuri'][$dag][$veld] = ($boek['zuri'][$dag][$veld] ?? 0) + $aantal;
    }
  }
  return $euro;
}

function ak_tel_route($soort) {
  if (!in_array($soort, ['zonder_ai', 'met_ai', 'vangnet'], true)) return;
  if (!empty($GLOBALS['AK_PROEF'])) {
    if ($soort === 'vangnet') $GLOBALS['AK_PROEF']['vangnet'] = (int)($GLOBALS['AK_PROEF']['vangnet'] ?? 0) + 1;
    return;
  }
  ak_bestand('he_ak_kosten', function (&$boek) use ($soort) {
    $dag = ak_vandaag();
    $boek['dagen'][$dag]['route'][$soort] = (int)($boek['dagen'][$dag]['route'][$soort] ?? 0) + 1;
    return true;
  });
}

function ak_boek_antwoord($j, $bron) {
  $model = $j['modelVersion'] ?? '';
  if (!in_array($model, AK_PROEF_MODELLEN, true)) $model = 'onbekend';
  $u = $j['usageMetadata'] ?? null;
  $euro = null;
  if (is_array($u)) {
    $kosten = ak_bestand('he_ak_kosten', function (&$boek) use ($u,$model,$bron,&$euro) {
      $dag = ak_vandaag();
      $euro = ak_tel_kosten($boek,$dag,$u,$model,$bron);
      return ak_maand($boek, substr($dag,0,7));
    });
    if ($bron === 'gesprek' || $bron === 'reactie' || $bron === 'zuri') ak_kosten_alarm($kosten);
  }
  return ['model'=>$model,'euro'=>$euro];
}

function ak_maand($boek, $maand) {
  $n = 0; $euro = 0; $in = 0; $korting = 0; $modellen = []; $laatste = []; $dagen = [];

  foreach ($boek['dagen'] ?? [] as $dag=>$d) {
    if (substr($dag,0,7) !== $maand) continue;
    if (isset($d['laatste'])) $laatste[$dag] = $d['laatste'];
    foreach ($d['modellen'] ?? [] as $m=>$aantal) $modellen[$m] = ($modellen[$m] ?? 0) + $aantal;
    $in += (int)($d['in'] ?? 0);
    $korting += (int)($d['korting'] ?? 0);
    $n += (int)($d['vragen'] ?? 0);
    $euro += (float)($d['euro'] ?? 0);
    $rt = is_array($d['route'] ?? null) ? $d['route'] : [];
    $dagen[$dag] = [
      'dag' => $dag,
      'zonder_ai' => (int)($rt['zonder_ai'] ?? 0),
      'met_ai' => (int)($rt['met_ai'] ?? 0),
      'vangnet' => (int)($rt['vangnet'] ?? 0),
      'euro' => (float)($d['euro'] ?? 0)
    ];
  }
  ksort($laatste);
  krsort($dagen);
  return ['in'=>$in,'korting'=>$korting,'laatste'=>end($laatste) ?: null,'modellen'=>$modellen,'maand'=>$maand, 'vragen'=>$n, 'euro'=>$euro, 'cent'=>$n ? 100*$euro/$n : null,
          'grens'=>$boek['grens'] ?? 15, 'dagen'=>array_values(array_slice($dagen, 0, 7))];
}

function ak_kosten() {
  $pad = he_al_map('he_beheer').'/he_ak_kosten.json';
  $boek = is_file($pad) ? json_decode((string)@file_get_contents($pad), true) : [];
  return is_array($boek) ? ak_maand($boek, substr(ak_vandaag(),0,7)) : null;
}

function zuri_kosten() {
  $pad = he_al_map('he_beheer').'/he_ak_kosten.json';
  $boek = is_file($pad) ? json_decode((string)@file_get_contents($pad), true) : [];
  if (!is_array($boek)) return null;
  $maand = substr(ak_vandaag(), 0, 7);
  $n = 0; $euro = 0.0;
  foreach ($boek['zuri'] ?? [] as $dag => $d) {
    if (substr($dag, 0, 7) !== $maand) continue;
    $n += (int)($d['vragen'] ?? 0);
    $euro += (float)($d['euro'] ?? 0);
  }
  $totaal = ak_maand($boek, $maand);
  return ['maand' => $maand, 'vragen' => $n, 'euro' => $euro, 'totaal_euro' => $totaal['euro'], 'grens' => $totaal['grens']];
}

function ak_kosten_alarm($k) {
  if (!$k || $k['euro'] <= $k['grens']) return;
  he_alarm('ak_kosten_'.$k['maand'], 'Ama, Kofi en Zuri kosten deze maand naar schatting € ' .
    number_format($k['euro'],2,',','.') . '. Je waarschuwing staat op € ' .
    number_format($k['grens'],2,',','.') . '.', 32*86400);
}
