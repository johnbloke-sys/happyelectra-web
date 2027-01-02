<?php
/* Stem voor de film (opdracht 143, John 2-1-2027):
 * - Gebruikt dezelfde Google AI Studio-sleutel als Ama en Kofi (he_ak.json -> g) met Gemini TTS (gemini-3.8-flash-lite-tts).
 * - Geen tweede sleutel of apart Google Cloud-project nodig; ondersteunt 100+ talen waaronder NL, EN, FR, ES en SW.
 * - Vaste grens: hooguit € 2,00 per maand, meegeteld in Kosten van Ama en Kofi (he_ak_kosten.json).
 * - Goedgekeurde zinnen worden licht opgeslagen op de server (mp3, één stem per taal, hooguit 700 kB per taal).
 * - Is er nog geen stem voor een taal/zin? Dan geeft GET 404 terug en werkt de film met alleen tekst.
 */
require_once __DIR__ . '/ak.php';

const FILM_STEM_MODEL = 'gemini-3.8-flash-lite-tts';
const FILM_STEM_MAX_EURO = 2.00;
const FILM_STEM_MAX_BYTES = 716800; // 700 kB per taal voor de hele film
const FILM_STEM_TALEN = ['nl' => 'Nederlands', 'en' => 'English', 'fr' => 'Français', 'es' => 'Español', 'sw' => 'Kiswahili'];
const FILM_STEM_STEMMEN = [
  'Kore'   => 'Rustige vrouwenstem (Kore)',
  'Charon' => 'Rustige mannenstem (Charon)',
];
const FILM_STEM_FILMS = ['wasmachine'];

function film_stem_proefzin($taal) {
  static $Z = [
    'nl' => 'In deze film zie je stap voor stap hoe de wasmachine werkt.',
    'en' => 'In this film you see step by step how the washing machine works.',
    'fr' => 'Dans ce film, vous voyez étape par étape comment fonctionne la machine à laver.',
    'es' => 'En esta película ves paso a paso cómo funciona la lavadora.',
    'sw' => 'Katika filamu hii unaona hatua kwa hatua jinsi mashine ya kufulia inavyofanya kazi.',
  ];
  return isset($Z[$taal]) ? $Z[$taal] : $Z['en'];
}

function film_stem_map($film, $taal) {
  $d = ak_map() . '/film_stem/' . $film . '/' . $taal;
  if (!is_dir($d)) @mkdir($d, 0700, true);
  return $d;
}

function film_stem_meta_lees($film, $taal) {
  $p = ak_map() . '/film_stem/' . $film . '/' . $taal . '/meta.json';
  $j = is_file($p) ? json_decode((string)@file_get_contents($p), true) : null;
  if (!is_array($j)) $j = ['stem' => '', 'zinnen' => []];
  if (!isset($j['zinnen']) || !is_array($j['zinnen'])) $j['zinnen'] = [];
  return $j;
}

function film_stem_meta_bewaar($film, $taal, $meta) {
  $d = film_stem_map($film, $taal);
  $p = $d . '/meta.json';
  $t = $p . '.nieuw';
  $js = json_encode($meta, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
  if (@file_put_contents($t, $js) !== strlen($js) || !@chmod($t, 0600) || !@rename($t, $p)) {
    @unlink($t);
    return false;
  }
  return true;
}

function film_stem_maand_euro() {
  $pad = he_al_map('he_beheer') . '/he_ak_kosten.json';
  $boek = is_file($pad) ? json_decode((string)@file_get_contents($pad), true) : [];
  if (!is_array($boek)) return 0.0;
  $maand = substr(ak_vandaag(), 0, 7);
  return isset($boek['film_stem'][$maand]) ? (float)$boek['film_stem'][$maand] : 0.0;
}

function film_stem_totaal_bytes($meta) {
  $tot = 0;
  foreach ($meta['zinnen'] ?? [] as $z) $tot += (int)($z['bytes'] ?? 0);
  return $tot;
}

function film_stem_status($film = 'wasmachine') {
  if (!in_array($film, FILM_STEM_FILMS, true)) $film = 'wasmachine';
  $s = ak_stand();
  $perTaal = [];
  foreach (array_keys(FILM_STEM_TALEN) as $taal) {
    $m = film_stem_meta_lees($film, $taal);
    $zinnen = [];
    foreach ($m['zinnen'] as $nr => $info) {
      $pad = ak_map() . '/film_stem/' . $film . '/' . $taal . '/' . sprintf('z%02d.mp3', (int)$nr);
      if (is_file($pad)) $zinnen[(string)$nr] = ['bytes' => (int)filesize($pad), 'stem' => (string)($info['stem'] ?? ''), 't' => (int)($info['t'] ?? 0), 'mime' => (string)($info['mime'] ?? 'audio/mpeg')];
    }
    $tot = 0; foreach ($zinnen as $z) $tot += $z['bytes'];
    $perTaal[$taal] = [
      'stem' => (string)($m['stem'] ?? ''),
      'proefzin' => film_stem_proefzin($taal),
      'bytes' => $tot,
      'max_bytes' => FILM_STEM_MAX_BYTES,
      'zinnen' => $zinnen ?: new stdClass,
    ];
  }
  return [
    'film' => $film,
    'model' => FILM_STEM_MODEL,
    'ai' => !empty($s['g']),
    'maand_euro' => round(film_stem_maand_euro(), 4),
    'max_euro' => FILM_STEM_MAX_EURO,
    'talen' => FILM_STEM_TALEN,
    'stemmen' => FILM_STEM_STEMMEN,
    'per_taal' => $perTaal,
  ];
}

function film_stem_pcm_naar_mp3($pcm, $sampleRate = 24000) {
  // Gebruik ffmpeg als het op de server staat: 24 kbps mono mp3 + 0,4 s rustige pauze aan het eind.
  $ffmpeg = function_exists('shell_exec') ? trim((string)@shell_exec('command -v ffmpeg 2>/dev/null')) : '';
  if ($ffmpeg !== '' && function_exists('proc_open')) {
    $cmd = sprintf('%s -hide_banner -loglevel error -f s16le -ar %d -ac 1 -i pipe:0 -af apad=pad_dur=0.4 -codec:a libmp3lame -b:a 24k -f mp3 pipe:1', escapeshellarg($ffmpeg), (int)$sampleRate);
    $proc = @proc_open($cmd, [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
    if (is_resource($proc)) {
      fwrite($pipes[0], $pcm); fclose($pipes[0]);
      $mp3 = stream_get_contents($pipes[1]); fclose($pipes[1]);
      fclose($pipes[2]);
      $rc = proc_close($proc);
      if ($rc === 0 && is_string($mp3) && strlen($mp3) > 64) return ['audio/mpeg', $mp3];
    }
  }
  // Terugval zonder ffmpeg: terugbrengen naar 12 kHz 8-bit mono + 0,4 s stilte (12 kB/s i.p.v. 48 kB/s);
  // de browser van John (beheer/stem_licht.js) perst dit daarna nog verder terug naar ~2,5 kB/s Opus/AAC.
  $stap = max(1, (int)round($sampleRate / 12000));
  $doelRate = (int)round($sampleRate / $stap);
  $n = (int)(strlen($pcm) / 2);
  $out = '';
  for ($i = 0; $i < $n; $i += $stap) {
    $s = unpack('v', substr($pcm, $i * 2, 2))[1];
    if ($s >= 32768) $s -= 65536;
    $out .= chr(max(0, min(255, (($s >> 8) + 128))));
  }
  $out .= str_repeat("\x80", (int)round($doelRate * 0.4));
  $len = strlen($out);
  $wav = 'RIFF' . pack('V', 36 + $len) . 'WAVEfmt ' . pack('VvvVVvv', 16, 1, 1, $doelRate, $doelRate, 1, 8) . 'data' . pack('V', $len) . $out;
  return ['audio/wav', $wav];
}

function film_stem_maak($taal, $stem, $tekst) {
  if (!isset(FILM_STEM_TALEN[$taal])) return ['ok' => false, 'fout' => 'fout'];
  if (!isset(FILM_STEM_STEMMEN[$stem])) return ['ok' => false, 'fout' => 'fout'];
  $tekst = trim((string)$tekst);
  if ($tekst === '' || strlen($tekst) > 600) return ['ok' => false, 'fout' => 'fout'];
  $s = ak_stand();
  if (empty($s['g'])) return ['ok' => false, 'fout' => 'stemgeenai'];
  if (film_stem_maand_euro() >= FILM_STEM_MAX_EURO) return ['ok' => false, 'fout' => 'stemgrens'];

  $taalNaam = FILM_STEM_TALEN[$taal];
  $opdracht = "Speak slowly, calmly and clearly in {$taalNaam}, for an instructional film, with a brief natural pause at the end:\n\n{$tekst}";
  $payload = [
    'contents' => [['parts' => [['text' => $opdracht]]]],
    'generationConfig' => [
      'responseModalities' => ['AUDIO'],
      'speechConfig' => [
        'voiceConfig' => [
          'prebuiltVoiceConfig' => ['voiceName' => $stem],
        ],
      ],
    ],
  ];
  $basis = ak_test('HE_AK_TEST') ?: 'https://generativelanguage.googleapis.com';
  $r = ak_web($basis . '/v1beta/models/' . FILM_STEM_MODEL . ':generateContent', ['Content-Type: application/json', 'x-goog-api-key: ' . $s['g']], json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE), 45);
  if ($r[0] !== 200) return ['ok' => false, 'fout' => $r[0] === 0 ? 'akweg' : 'stemweg'];
  $j = json_decode($r[1], true);
  if (!is_array($j)) return ['ok' => false, 'fout' => 'stemweg'];

  $part = $j['candidates'][0]['content']['parts'][0]['inlineData'] ?? null;
  if (!is_array($part) || empty($part['data']) || !is_string($part['data'])) return ['ok' => false, 'fout' => 'stemweg'];
  $raw = base64_decode($part['data'], true);
  if ($raw === false || strlen($raw) < 32) return ['ok' => false, 'fout' => 'stemweg'];
  $inMime = strtolower((string)($part['mimeType'] ?? 'audio/mpeg'));

  if (strpos($inMime, 'mpeg') !== false || strpos($inMime, 'mp3') !== false) {
    $mime = 'audio/mpeg';
    $audio = $raw;
  } else {
    $rate = 24000;
    if (preg_match('/rate=(\d+)/', $inMime, $m)) $rate = max(8000, min(48000, (int)$m[1]));
    list($mime, $audio) = film_stem_pcm_naar_mp3($raw, $rate);
  }

  // Kosten altijd meerekenen in Kosten van Ama en Kofi (en voor de € 2,00/maand grens)
  $u = isset($j['usageMetadata']) && is_array($j['usageMetadata']) ? $j['usageMetadata'] : [];
  if (empty($u['promptTokenCount']) && empty($u['candidatesTokenCount'])) {
    // Schatting op basis van tekstlengte en ~25 audio-tokens per seconde
    $u = ['promptTokenCount' => max(20, (int)ceil(strlen($opdracht) / 4)), 'candidatesTokenCount' => max(50, (int)ceil(strlen($tekst) * 2.5))];
  }
  ak_bestand('he_ak_kosten', function (&$boek) use ($u) {
    ak_tel_kosten($boek, ak_vandaag(), $u, FILM_STEM_MODEL, 'film_stem');
    return true;
  });

  return [
    'ok' => true,
    'mime' => $mime,
    'data' => base64_encode($audio),
    'bytes' => strlen($audio),
    'maand_euro' => round(film_stem_maand_euro(), 4),
  ];
}

function film_stem_kies($film, $taal, $stem) {
  if (!in_array($film, FILM_STEM_FILMS, true) || !isset(FILM_STEM_TALEN[$taal]) || !isset(FILM_STEM_STEMMEN[$stem])) return ['ok' => false, 'fout' => 'fout'];
  $m = film_stem_meta_lees($film, $taal);
  $m['stem'] = $stem;
  if (!film_stem_meta_bewaar($film, $taal, $m)) return ['ok' => false, 'fout' => 'opslag'];
  return ['ok' => true, 'film_stem' => film_stem_status($film)];
}

function film_stem_keur_goed($film, $taal, $zin, $b64, $stem = '') {
  if (!in_array($film, FILM_STEM_FILMS, true) || !isset(FILM_STEM_TALEN[$taal])) return ['ok' => false, 'fout' => 'fout'];
  $zin = (int)$zin;
  if ($zin < 1 || $zin > 60 || !is_string($b64) || strlen($b64) > 1000000) return ['ok' => false, 'fout' => 'fout'];
  $bytes = base64_decode($b64, true);
  if ($bytes === false || strlen($bytes) < 32) return ['ok' => false, 'fout' => 'fout'];
  // Controleer geldige MP3-, Ogg/Opus-, WebM/Opus-, MP4/AAC- of WAV-kop
  $b0 = ord($bytes[0]); $b1 = ord($bytes[1]);
  $mime = '';
  if (substr($bytes, 0, 3) === 'ID3' || ($b0 === 0xFF && ($b1 & 0xE0) === 0xE0)) $mime = 'audio/mpeg';
  elseif (substr($bytes, 0, 4) === 'OggS') $mime = 'audio/ogg';
  elseif (substr($bytes, 0, 4) === "\x1A\x45\xDF\xA3") $mime = 'audio/webm';
  elseif (substr($bytes, 4, 4) === 'ftyp') $mime = 'audio/mp4';
  elseif (substr($bytes, 0, 4) === 'RIFF' && substr($bytes, 8, 4) === 'WAVE') $mime = 'audio/wav';
  if ($mime === '') return ['ok' => false, 'fout' => 'fout'];

  $m = film_stem_meta_lees($film, $taal);
  $nieuwTot = strlen($bytes);
  foreach ($m['zinnen'] as $nr => $info) {
    if ((int)$nr !== $zin) $nieuwTot += (int)($info['bytes'] ?? 0);
  }
  if ($nieuwTot > FILM_STEM_MAX_BYTES) return ['ok' => false, 'fout' => 'stemvol'];

  $d = film_stem_map($film, $taal);
  $pad = $d . '/' . sprintf('z%02d.mp3', $zin);
  $tmp = $pad . '.nieuw';
  if (@file_put_contents($tmp, $bytes) !== strlen($bytes) || !@chmod($tmp, 0600) || !@rename($tmp, $pad)) {
    @unlink($tmp);
    return ['ok' => false, 'fout' => 'opslag'];
  }
  if ($stem !== '' && isset(FILM_STEM_STEMMEN[$stem])) $m['stem'] = $stem;
  $m['zinnen'][(string)$zin] = ['bytes' => strlen($bytes), 'mime' => $mime, 'stem' => (string)($m['stem'] ?? ''), 't' => time()];
  if (!film_stem_meta_bewaar($film, $taal, $m)) return ['ok' => false, 'fout' => 'opslag'];
  return ['ok' => true, 'film_stem' => film_stem_status($film)];
}

function film_stem_wis_zin($film, $taal, $zin) {
  if (!in_array($film, FILM_STEM_FILMS, true) || !isset(FILM_STEM_TALEN[$taal])) return ['ok' => false, 'fout' => 'fout'];
  $zin = (int)$zin;
  if ($zin < 1 || $zin > 60) return ['ok' => false, 'fout' => 'fout'];
  $m = film_stem_meta_lees($film, $taal);
  $pad = ak_map() . '/film_stem/' . $film . '/' . $taal . '/' . sprintf('z%02d.mp3', $zin);
  if (is_file($pad)) @unlink($pad);
  unset($m['zinnen'][(string)$zin]);
  film_stem_meta_bewaar($film, $taal, $m);
  return ['ok' => true, 'film_stem' => film_stem_status($film)];
}

/* ---------- publiek uitleveren van goedgekeurde zinnen voor de film ---------- */
if (isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) {
  header('X-Content-Type-Options: nosniff');
  header('X-Robots-Tag: noindex, nofollow');
  if ($_SERVER['REQUEST_METHOD'] !== 'GET') { http_response_code(405); exit; }
  $film = isset($_GET['film']) && is_string($_GET['film']) ? $_GET['film'] : 'wasmachine';
  $taal = isset($_GET['taal']) && is_string($_GET['taal']) ? $_GET['taal'] : 'nl';
  if (!in_array($film, FILM_STEM_FILMS, true) || !isset(FILM_STEM_TALEN[$taal])) { http_response_code(404); exit; }

  if (!empty($_GET['lijst'])) {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: public, max-age=300');
    $m = film_stem_meta_lees($film, $taal);
    $klaar = [];
    foreach ($m['zinnen'] as $nr => $info) {
      $pad = ak_map() . '/film_stem/' . $film . '/' . $taal . '/' . sprintf('z%02d.mp3', (int)$nr);
      if (is_file($pad)) $klaar[] = (int)$nr;
    }
    sort($klaar);
    echo json_encode(['film' => $film, 'taal' => $taal, 'zinnen' => $klaar]);
    exit;
  }

  $zin = isset($_GET['zin']) ? (int)$_GET['zin'] : 0;
  if ($zin < 1 || $zin > 60) { http_response_code(404); exit; }
  $pad = ak_map() . '/film_stem/' . $film . '/' . $taal . '/' . sprintf('z%02d.mp3', $zin);
  if (!is_file($pad)) { http_response_code(404); exit; }
  $m = film_stem_meta_lees($film, $taal);
  $mime = isset($m['zinnen'][(string)$zin]['mime']) ? (string)$m['zinnen'][(string)$zin]['mime'] : 'audio/mpeg';
  header('Content-Type: ' . $mime);
  header('Cache-Control: public, max-age=86400');
  header('Content-Length: ' . filesize($pad));
  readfile($pad);
  exit;
}
