<?php
/* Gedeeld fundament voor Telegram-bots (opdracht 68, John 29-12-2026).
 * - Zelfde vaste opslagmap buiten de website als he_ak.json, met hetzelfde bestandsslot.
 * - Een kapot JSON-bestand wordt nooit stil overschreven.
 * - Steden, tijdzones, minuten en vergoedingen komen rechtstreeks uit steden.js (geen vaste bedragen hier).
 */
if (isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) { http_response_code(404); exit; }

require_once __DIR__ . '/alarm.php';

function bot_map() {
  $test = (string)getenv('HE_BOT_TEST_DIR');
  if ($test !== '' && strpos($test, sys_get_temp_dir()) === 0 && strpos($test, '..') === false) {
    if (!is_dir($test)) @mkdir($test, 0700, true);
    return $test;
  }
  $d = he_al_map('he_beheer');
  if (!is_dir($d)) @mkdir($d, 0700, true);
  return $d;
}

function bot_lees($naam) {
  $p = bot_map() . '/' . $naam . '.json';
  if (!is_file($p)) return [];
  $raw = @file_get_contents($p);
  if ($raw === false) return null;
  if (trim($raw) === '') return [];
  $x = json_decode($raw, true);
  return is_array($x) ? $x : null;
}

function bot_bestand($naam, $doe) {
  $d = bot_map();
  $p = $d . '/' . $naam . '.json';
  $l = @fopen($d . '/' . $naam . '.lock', 'c');
  if (!$l || !flock($l, LOCK_EX)) { if ($l) fclose($l); return null; }
  if (is_file($p)) {
    $raw = @file_get_contents($p);
    $x = ($raw !== false && trim($raw) === '') ? [] : json_decode((string)$raw, true);
  } else {
    $x = [];
  }
  if (!is_array($x)) { flock($l, LOCK_UN); fclose($l); return null; }
  $oud = json_encode($x, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
  $r = $doe($x);
  $js = json_encode($x, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
  if ($js !== false && $js !== $oud) {
    $t = $p . '.nieuw.' . getmypid();
    if (@file_put_contents($t, $js) !== strlen($js) || !@chmod($t, 0600) || !@rename($t, $p)) {
      @unlink($t);
      $r = null;
    }
  }
  flock($l, LOCK_UN);
  fclose($l);
  return $r;
}

function bot_webhook_ok($geheim) {
  if (!is_string($geheim) || $geheim === '') return false;
  if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') return false;
  $kop = isset($_SERVER['HTTP_X_TELEGRAM_BOT_API_SECRET_TOKEN']) ? (string)$_SERVER['HTTP_X_TELEGRAM_BOT_API_SECRET_TOKEN'] : '';
  return $kop !== '' && hash_equals($geheim, $kop);
}

function bot_dubbel(&$G, $update_id) {
  $id = (int)$update_id;
  if ($id <= 0) return false;
  if (!isset($G['u']) || !is_array($G['u'])) $G['u'] = [];
  if (in_array($id, $G['u'], true)) return true;
  $G['u'][] = $id;
  if (count($G['u']) > 200) $G['u'] = array_slice($G['u'], -200);
  return false;
}

/* ---------- steden, minuten en vergoedingen rechtstreeks uit steden.js ---------- */
function bot_steden_eval_num($expr) {
  $e = trim((string)$expr);
  if (preg_match('/^(\d+(?:\.\d+)?)\s*\*\s*(\d+(?:\.\d+)?)$/', $e, $m)) return (float)$m[1] * (float)$m[2];
  if (preg_match('/^(\d+(?:\.\d+)?)\s*\/\s*(\d+(?:\.\d+)?)$/', $e, $m) && (float)$m[2] != 0.0) return (float)$m[1] / (float)$m[2];
  return (float)$e;
}

function bot_steden() {
  static $cache = null;
  if ($cache !== null) return $cache;
  $pad = dirname(__DIR__) . '/steden.js';
  $src = is_readable($pad) ? (string)file_get_contents($pad) : '';
  $steden = [];
  $taken = [];
  $taal = [];

  if (preg_match('/var\s+S\s*=\s*\{(.*?)\n\};/s', $src, $ms)) {
    $blok = $ms[1];
    $keys = ['kumasi', 'kitale', 'conakry', 'dakar', 'lagos', 'nairobi', 'kampala', 'kigali'];
    foreach ($keys as $k) {
      if (!preg_match('/\b' . $k . '\s*:\s*\{(.*?erven\s*:\s*\d+\s*)\}/s', $blok, $mc)) continue;
      $c = $mc[1];
      $str = function ($veld) use ($c) {
        return preg_match('/\b' . $veld . '\s*:\s*\'([^\']*)\'/', $c, $m) ? $m[1] : '';
      };
      $num = function ($veld) use ($c) {
        return preg_match('/\b' . $veld . '\s*:\s*([0-9.\/\* ]+)/', $c, $m) ? bot_steden_eval_num($m[1]) : 0.0;
      };
      $uur = ['minimum' => 0.0, 'helper' => 0.0, 'vraag' => 0.0, 'motor' => 0.0];
      if (preg_match('/uur\s*:\s*\{([^}]*)\}/', $c, $mu)) {
        foreach (array_keys($uur) as $uk) {
          if (preg_match('/\b' . $uk . '\s*:\s*([0-9.]+)/', $mu[1], $mv)) $uur[$uk] = (float)$mv[1];
        }
      }
      $data = [0.0, 0.0];
      if (preg_match('/data\s*:\s*\[\s*([0-9.]+)\s*,\s*([0-9.]+)\s*\]/', $c, $md)) {
        $data = [(float)$md[1], (float)$md[2]];
      }
      $land = preg_match("/\bland\s*:\s*\{[^}]*\bnl\s*:\s*'([^']*)'/", $c, $mln) ? $mln[1] : '';
      $stroom = preg_match('/\bprijs\s*:\s*\{[^}]*\bstroom\s*:\s*([0-9.]+)/', $c, $mst) ? (float)$mst[1] : 0.0;
      $steden[$k] = [
        'key' => $k,
        'naam' => $str('naam') ?: ucfirst($k),
        'land' => $land,
        'munt' => $str('munt'),
        'koers' => $num('koers'),
        'geld' => $str('geld'),
        'tz' => $str('tz') ?: 'UTC',
        'stroom' => $stroom,
        'uur' => $uur,
        'data' => $data,
        'vervoer' => $num('vervoer'),
        'rond' => max(1.0, $num('rond')),
        'erven' => (int)$num('erven')
      ];
    }
  }

  if (preg_match('/var\s+T\s*=\s*\{(.*?)\}\s*,/s', $src, $mt)) {
    if (preg_match_all("/'([A-Za-z0-9-]+)'\s*:\s*\[([^\]]+)\]/", $mt[1], $all, PREG_SET_ORDER)) {
      foreach ($all as $row) {
        $vals = array_map(function ($x) { return (float)trim($x); }, explode(',', $row[2]));
        $taken[$row[1]] = $vals;
      }
    }
  }

  if (preg_match('/\bL\s*=\s*\{((?:[^{}]|\{[^}]*\})*)\}/s', $src, $ml)) {
    if (preg_match_all('/([a-z]+)\s*:\s*\{([^}]+)\}/', $ml[1], $all, PREG_SET_ORDER)) {
      foreach ($all as $row) {
        $stad = $row[1];
        $taal[$stad] = [];
        if (preg_match_all("/'(LANG-T\d+)'\s*:\s*([0-9.]+)/", $row[2], $lt, PREG_SET_ORDER)) {
          foreach ($lt as $item) $taal[$stad][$item[1]] = (float)$item[2];
        }
      }
    }
  }

  return $cache = ['steden' => $steden, 'taken' => $taken, 'taal' => $taal];
}

function bot_stad_ok($stad) {
  $d = bot_steden();
  return is_string($stad) && isset($d['steden'][$stad]);
}

function bot_marktreis($s) {
  $uur = max($s['uur']['vraag'], $s['uur']['minimum']);
  return (int)(ceil(($uur + $s['vervoer']) / $s['rond'] - 1e-9) * $s['rond']);
}

function bot_taak_info($stad, $code) {
  $d = bot_steden();
  if (!isset($d['steden'][$stad])) return null;
  $s = $d['steden'][$stad];
  $t = null;
  if (isset($d['taken'][$code])) {
    $t = $d['taken'][$code];
  } elseif (isset($d['taal'][$stad][$code])) {
    $t = [0.0, $d['taal'][$stad][$code], 1.0];
  }
  if ($t === null) return null;

  $u = $s['uur'];
  $h = max($u['helper'], $u['minimum']);
  $v = max($u['vraag'], $u['minimum']);
  $a = max(2 * $h, $v);
  $motor = $u['motor'] > 0 ? $u['motor'] : $a;

  $vakMin = isset($t[0]) ? (float)$t[0] : 0.0;
  $gewMin = isset($t[1]) ? (float)$t[1] : 0.0;
  $dataType = isset($t[2]) ? (float)$t[2] : 0.0;
  $heeftVervoer = !empty($t[3]);
  $isMotor = !empty($t[4]);
  if (preg_match('/^DC-T5[a-d]$/D', $code)) {
    $gewMin -= 60; // Heen en terug staan apart als dagreis.
    $heeftVervoer = false;
  }

  $dataKost = $dataType == 2.0 ? $s['data'][1] : $s['data'][0] * $dataType;
  $raw = ($vakMin * ($isMotor ? $motor : $a) + $gewMin * $v) / 60.0 + $dataKost + ($heeftVervoer ? $s['vervoer'] : 0.0);
  $bedrag = (int)(ceil($raw / $s['rond'] - 1e-9) * $s['rond']);
  $minuten = $vakMin + $gewMin;
  $minStr = (floor($minuten) == $minuten) ? (string)(int)$minuten : rtrim(rtrim(number_format($minuten, 1, '.', ''), '0'), '.');

  return [
    'code' => $code,
    'minuten' => $minuten,
    'minuten_tekst' => $minStr,
    'bedrag' => $bedrag,
    'munt' => $s['munt'],
    'bedrag_tekst' => $s['munt'] . ' ' . number_format($bedrag, 0, '.', ','),
    'geld' => $s['geld']
  ];
}

function bot_open_taken($stad) {
  $d = bot_steden();
  if (!isset($d['steden'][$stad])) return [];
  $lijst = ['DC-T0', 'DC-T0b', 'DC-T2'];
  if (!empty($d['taal'][$stad])) {
    foreach (array_keys($d['taal'][$stad]) as $lt) $lijst[] = $lt;
  }
  return $lijst;
}
