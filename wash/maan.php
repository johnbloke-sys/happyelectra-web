<?php
/* €10 per nieuwe maan (proef, besluit John 22-12-2026). Hoort bij wash/runners.php en wash/beheer.php.
 * - Staat overal uit, tot John het per land aanzet op zijn dashboard.
 * - Meedoen: open groep, minstens 5 lopers die in 3 van de laatste 4 weken iets invulden, en één zin van de trainer.
 * - Stemmen: van 5 dagen vóór de nieuwe maan tot en met die dag. Eén stem per loper, niet op de eigen groep. Nooit loten.
 * - Wie won, slaat 3 rondes over. Minder dan 3 groepen: geen stemming.
 * - John bevestigt de uitslag; pas dan ziet iedereen hem. Betalen gaat buiten de app.
 * - Na de uitslag gooien we weg wie waarop stemde. Alleen het aantal per groep blijft staan, hooguit een jaar.
 */
if (isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) { http_response_code(404); exit; }
const HM_BEDRAG = 10; const HM_MINLOPERS = 5; const HM_MINGROEPEN = 3; const HM_DAGEN = 5; const HM_LID = 14; const HM_RUN = 28; const HM_RUST = 3; const HM_ZIN = 140;

function hm_vandaag() { $x = PHP_SAPI === 'cli-server' ? (int)getenv('HE_DAG_TEST') : 0; return (int)floor(time() / 86400) + $x; } // verschuiven kan alleen op onze eigen testcomputer
function hm_dag($k) { // dag van nieuwe maan nummer k; zelfde som als hr_maanmoment in runners.php
  $T = $k / 1236.85; $r = M_PI / 180; $J = 2451550.09766 + 29.530588861 * $k + 0.00015437 * $T * $T;
  $M = (2.5534 + 29.1053567 * $k) * $r; $P = (201.5643 + 385.81693528 * $k) * $r; $F = (160.7108 + 390.67050284 * $k) * $r;
  return (int)floor($J - 0.4072 * sin($P) + 0.1722 * sin($M) + 0.0161 * sin(2 * $P) + 0.0104 * sin(2 * $F) - 2440587.5);
}
function hm_komend($nu) { $k = (int)floor(($nu - 10962) / 29.530588861) - 1; while (hm_dag($k) < $nu) $k++; return $k; } // vandaag nieuwe maan telt nog mee
function hm_basis(&$db) { if (!isset($db['maan']) || !is_array($db['maan'])) $db['maan'] = []; foreach (['aan', 'r', 'z'] as $x) if (!isset($db['maan'][$x]) || !is_array($db['maan'][$x])) $db['maan'][$x] = []; }
function hm_actief($db, $tid, $nu) { // lopers die in 3 van de laatste 4 weken iets invulden
  $n = 0; foreach ($db['p'] as $u) { if (!isset($u['gt']) || (string)$u['gt'] !== (string)$tid) continue; $w = []; foreach ($u['r'] as $r) { $x = $nu - $r['d']; if ($x >= 0 && $x < 28) $w[intdiv($x, 7)] = 1; } if (count($w) >= 3) $n++; }
  return $n;
}
function hm_rust($db, $tid, $k) { foreach ($db['maan']['r'] as $q => $r) if ((int)$q < $k && (int)$q >= $k - HM_RUST && isset($r['wie']) && (string)$r['wie'] === (string)$tid) return (int)$q; return 0; }
function hm_waarom($db, $tid, $k, $nu) { // wat er nog ontbreekt om mee te doen; leeg = de groep doet mee
  $t = $db['t'][$tid]; $o = [];
  if (!in_array($t['c'], $db['maan']['aan'], true)) return ['uit'];
  if (!$t['open']) $o[] = 'open'; if (hm_actief($db, $tid, $nu) < HM_MINLOPERS) $o[] = 'lopers'; if (hm_rust($db, $tid, $k)) $o[] = 'rust';
  if (empty($db['maan']['z'][$tid]) || $db['maan']['z'][$tid]['k'] !== $k) $o[] = 'zin';
  return $o;
}
function hm_ronde(&$db, $nu) { // houdt de rondes bij; true als er iets veranderde
  hm_basis($db); $m = &$db['maan']; $w = false; $k = hm_komend($nu);
  foreach (array_keys($m['r']) as $q) if (hm_dag((int)$q) < $nu - 370) { unset($m['r'][$q]); $w = true; }
  foreach (array_keys($m['z']) as $tid) if (!isset($db['t'][$tid]) || $m['z'][$tid]['k'] < $k - 1) { unset($m['z'][$tid]); $w = true; }
  if ($m['aan'] && $nu >= hm_dag($k) - HM_DAGEN && !isset($m['r'][$k])) { // de lijst staat vast zodra het stemmen begint
    $l = []; foreach (array_keys($db['t']) as $tid) if (!hm_waarom($db, $tid, $k, $nu)) $l[(string)$tid] = ['n' => $db['t'][$tid]['n'], 'c' => $db['t'][$tid]['c'], 'ci' => $db['t'][$tid]['ci'], 'z' => $m['z'][$tid]['t'], 'l' => hm_actief($db, $tid, $nu)];
    $m['r'][$k] = ['l' => $l, 's' => [], 'st' => count($l) < HM_MINGROEPEN ? 'weinig' : 'open']; $w = true;
  }
  foreach (array_keys($m['r']) as $q) if ($m['r'][$q]['st'] === 'open' && hm_dag((int)$q) < $nu) { // tellen, en daarna weggooien wie waarop stemde
    $r = &$m['r'][$q]; $tel = []; foreach ($r['l'] as $tid => $x) $tel[$tid] = 0; $eigen = [];
    foreach ($r['s'] as $key => $tid) if (isset($tel[$tid])) { $tel[$tid]++; $g = isset($db['p'][$key]['gt']) ? (string)$db['p'][$key]['gt'] : ''; $eigen[$g] = (isset($eigen[$g]) ? $eigen[$g] : 0) + 1; }
    $leden = []; foreach ($db['p'] as $u) if (isset($u['gt']) && empty($u['los'])) $leden[(string)$u['gt']] = (isset($leden[(string)$u['gt']]) ? $leden[(string)$u['gt']] : 0) + 1;
    $u = []; foreach ($tel as $tid => $n) $u[] = [(string)$tid, $n, empty($leden[$tid]) ? 0 : round(min(1, (isset($eigen[$tid]) ? $eigen[$tid] : 0) / $leden[$tid]), 3)]; // derde getal: welk deel van de eigen lopers stemde mee
    usort($u, function ($a, $b) { return $b[1] <=> $a[1] ?: $b[2] <=> $a[2] ?: strcmp($a[0], $b[0]); });
    $r['u'] = $u; $r['s'] = []; $r['st'] = $u && $u[0][1] > 0 ? 'wacht' : 'geen'; $r['gelijk'] = count($u) > 1 && $u[0][1] === $u[1][1] && $u[0][2] == $u[1][2] ? 1 : 0; $w = true; unset($r);
    if ($m['r'][$q]['st'] === 'wacht' && isset($GLOBALS['SEIN'])) $GLOBALS['SEIN']['maan'] = 'De uitslag van de nieuwe maan staat klaar. Kijk op je dashboard.';
  }
  return $w;
}
function hm_mag($db, $key, $nu) { // mag deze loper stemmen? leeg = ja
  if (!isset($db['p'][$key])) return 'eerst'; $u = $db['p'][$key];
  if (!in_array($u['c'], $db['maan']['aan'], true)) return 'uit';
  if (!isset($u['lf']) || ($u['lf'] === 1 && empty($u['jo']))) return 'leeftijd';
  $sinds = isset($u['sd']) ? $u['sd'] : 0; if (!$sinds) $sinds = $nu - 60; // lopers van vóór deze versie: datum onbekend, dan niet tegenhouden
  if ($nu - $sinds < HM_LID) return 'nieuw';
  foreach ($u['r'] as $r) if ($r['d'] <= $nu && $r['d'] > $nu - HM_RUN) return '';
  return 'run';
}
function hm_uitslag($db, $land) { // laatste bevestigde uitslag, voor iedereen in een land waar het aan staat
  $q = array_keys($db['maan']['r']); rsort($q);
  foreach ($q as $k) { $r = $db['maan']['r'][$k]; if ($r['st'] === 'klaar') return ['nm' => gmdate('Y-m-d', hm_dag((int)$k) * 86400), 'n' => isset($db['t'][$r['wie']]) ? $db['t'][$r['wie']]['n'] : $r['l'][$r['wie']]['n'], 'c' => $r['l'][$r['wie']]['c'], 'ci' => $r['l'][$r['wie']]['ci'], 'z' => $r['l'][$r['wie']]['z'], 'na' => isset($r['na']) ? $r['na'] : '']; }
  return null;
}
function hm_kort($db, $land, $nu) { // voor het bord
  if (!in_array($land, $db['maan']['aan'], true)) return null; $k = hm_komend($nu); $r = isset($db['maan']['r'][$k]) ? $db['maan']['r'][$k] : null;
  return ['nm' => gmdate('Y-m-d', hm_dag($k) * 86400), 'van' => gmdate('Y-m-d', (hm_dag($k) - HM_DAGEN) * 86400), 'st' => $r ? $r['st'] : 'voor', 'e' => HM_BEDRAG, 'uit' => hm_uitslag($db, $land)];
}
function hm_zie($db, $key, $tid, $nu) { // het hele scherm; $tid = groep van de trainer, of ''
  $land = $tid !== '' ? $db['t'][$tid]['c'] : (isset($db['p'][$key]) ? $db['p'][$key]['c'] : ''); $o = hm_kort($db, $land, $nu); if ($o === null) return ['ok' => true, 'aan' => 0];
  $k = hm_komend($nu); $r = isset($db['maan']['r'][$k]) ? $db['maan']['r'][$k] : null; $o = ['ok' => true, 'aan' => 1] + $o; $gt = isset($db['p'][$key]['gt']) ? (string)$db['p'][$key]['gt'] : '';
  if ($r && $r['st'] === 'open') { $o['kand'] = []; foreach ($r['l'] as $id => $x) $o['kand'][] = ['id' => (string)$id, 'n' => isset($db['t'][$id]) ? $db['t'][$id]['n'] : $x['n'], 'c' => $x['c'], 'ci' => $x['ci'], 'z' => $x['z'], 'l' => $x['l'], 'ik' => $gt === (string)$id || $tid === (string)$id ? 1 : 0]; $o['mag'] = hm_mag($db, $key, $nu); $o['mijn'] = isset($r['s'][$key]) ? $r['s'][$key] : ''; }
  if ($tid !== '') { $o['tr'] = ['mist' => $r ? [] : hm_waarom($db, $tid, $k, $nu), 'mee' => $r && isset($r['l'][$tid]) ? 1 : 0, 'z' => !empty($db['maan']['z'][$tid]) && $db['maan']['z'][$tid]['k'] === $k ? $db['maan']['z'][$tid]['t'] : '', 'l' => hm_actief($db, $tid, $nu), 'won' => 0];
    foreach ($db['maan']['r'] as $q => $x) if ($x['st'] === 'klaar' && (string)$x['wie'] === $tid && (int)$q >= $k - 2) $o['tr'] = ['won' => (int)$q, 'na' => isset($x['na']) ? $x['na'] : ''] + $o['tr']; }
  return $o;
}
/* acties uit de app; geeft [antwoord, http-code, gewijzigd] */
function hm_doe(&$db, $wat, $in, $key, $tid, $nu, $tekst) {
  $k = hm_komend($nu); $m = &$db['maan']; $fout = function ($f, $c = 422) { return [['ok' => false, 'fout' => $f], $c, false]; };
  if ($wat === 'stem') { $r = isset($m['r'][$k]) ? $m['r'][$k] : null; $id = isset($in['id']) && is_string($in['id']) ? $in['id'] : '';
    if (!$r || $r['st'] !== 'open') return $fout('dicht'); $g = hm_mag($db, $key, $nu); if ($g !== '') return $fout($g, 403);
    if (!isset($r['l'][$id])) return $fout('weg', 404); if (isset($db['p'][$key]['gt']) && (string)$db['p'][$key]['gt'] === $id) return $fout('eigen');
    foreach ($db['t'] as $q => $t) if ((string)$q === $id && isset($in['tk']) && is_string($in['tk']) && hash_equals($t['tk'], hash('sha256', 'he-trainer|' . $in['tk']))) return $fout('eigen');
    $m['r'][$k]['s'][$key] = $id; return [null, 200, true]; }
  if ($tid === '') return $fout('weg', 404);
  if ($wat === 'zin') { if (isset($m['r'][$k])) return $fout('dicht'); if (!in_array($db['t'][$tid]['c'], $m['aan'], true)) return $fout('uit', 403); $t = $tekst(isset($in['t']) ? $in['t'] : ''); if ($t === '') return $fout('naam'); $m['z'][$tid] = ['k' => $k, 't' => $t]; return [null, 200, true]; }
  if ($wat === 'na') { $t = $tekst(isset($in['t']) ? $in['t'] : ''); if ($t === '') return $fout('naam'); foreach ($m['r'] as $q => $r) if ($r['st'] === 'klaar' && (string)$r['wie'] === $tid && (int)$q >= $k - 2) { $m['r'][$q]['na'] = $t; return [null, 200, true]; } return $fout('weg', 404); }
  return $fout('weg', 400);
}
/* voor het dashboard van John */
function hm_beheer($db, $nu) {
  $k = hm_komend($nu); $q = array_keys($db['maan']['r']); rsort($q); $l = [];
  foreach (array_slice($q, 0, 13) as $x) { $r = $db['maan']['r'][$x]; $g = []; foreach ($r['l'] as $id => $y) $g[(string)$id] = ['n' => $y['n'], 'c' => $y['c'], 'z' => $y['z']];
    $l[] = ['k' => (int)$x, 'nm' => hm_dag((int)$x) * 86400, 'st' => $r['st'], 'g' => $g ?: new stdClass, 'u' => isset($r['u']) ? $r['u'] : [], 'gelijk' => !empty($r['gelijk']), 'wie' => isset($r['wie']) ? (string)$r['wie'] : '', 'bet' => !empty($r['bet']), 'na' => isset($r['na']) ? $r['na'] : '', 'n' => count($r['s'])]; }
  $kl = []; foreach (array_keys($db['t']) as $tid) if (in_array($db['t'][$tid]['c'], $db['maan']['aan'], true)) $kl[] = ['n' => $db['t'][$tid]['n'], 'c' => $db['t'][$tid]['c'], 'id' => (string)$tid, 'mist' => hm_waarom($db, $tid, $k, $nu), 'z' => !empty($db['maan']['z'][$tid]) ? $db['maan']['z'][$tid]['t'] : ''];
  return ['e' => HM_BEDRAG, 'aan' => $db['maan']['aan'], 'nm' => hm_dag($k) * 86400, 'van' => (hm_dag($k) - HM_DAGEN) * 86400, 'r' => $l, 'kl' => array_slice($kl, 0, 100)];
}
function hm_bdoe(&$db, $in) { // true = gelukt
  hm_basis($db); $m = &$db['maan']; $wat = isset($in['wat']) && is_string($in['wat']) ? $in['wat'] : '';
  if ($wat === 'land') { $c = isset($in['c']) && is_string($in['c']) && preg_match('/^[A-Z]{2}$/D', $in['c']) ? $in['c'] : ''; if ($c === '') return false; $m['aan'] = array_values(array_diff($m['aan'], [$c])); if (!empty($in['aan'])) $m['aan'][] = $c; return true; }
  if ($wat === 'zinweg') { $id = isset($in['id']) && is_string($in['id']) ? $in['id'] : ''; if (!isset($m['z'][$id])) return false; unset($m['z'][$id]); return true; }
  $k = isset($in['k']) && is_int($in['k']) ? $in['k'] : -1; if (!isset($m['r'][$k])) return false; $r = &$m['r'][$k]; $id = isset($in['id']) && is_string($in['id']) ? $in['id'] : '';
  if ($wat === 'uitgroep' && $r['st'] === 'open' && isset($r['l'][$id])) { unset($r['l'][$id]); foreach ($r['s'] as $q => $x) if ($x === $id) unset($r['s'][$q]); if (count($r['l']) < HM_MINGROEPEN) $r['st'] = 'weinig'; return true; }
  if ($wat === 'goed' && $r['st'] === 'wacht' && isset($r['l'][$id])) { $r['wie'] = $id; $r['st'] = 'klaar'; return true; }
  if ($wat === 'geen' && $r['st'] === 'wacht') { $r['st'] = 'geen'; return true; }
  if ($wat === 'terug' && $r['st'] === 'klaar' && empty($r['bet'])) { unset($r['wie']); $r['st'] = 'wacht'; return true; }
  if ($wat === 'betaald' && $r['st'] === 'klaar') { $r['bet'] = empty($in['aan']) ? 0 : 1; return true; }
  if ($wat === 'naweg' && isset($r['na'])) { unset($r['na']); return true; }
  return false;
}
