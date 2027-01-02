<?php
/**
 * Test voor Stem voor de film (opdracht 143) met nagemaakte Google Gemini TTS:
 * - Draait zonder netwerk/sockets (werkt onder seccomp in tests/alles.py).
 * - Twee stemmen vergelijken in alle 5 talen, één stem kiezen per taal.
 * - Per zin maken, opnieuw maken, goedkeuren, wissen; licht opgeslagen (<= 700 kB per taal).
 * - Vaste maandgrens € 2,00 afgedwongen én kosten meegeteld in Kosten van Ama en Kofi (ak_kosten).
 * - Geen sleutel in antwoorden of opgeslagen metadata.
 */
putenv('HE_AK_TEST=http://127.0.0.1:18998');
require_once dirname(__DIR__) . '/wash/film_stem.php';

$akMap = ak_map();
$oudAk = is_file($akMap . '/he_ak.json') ? file_get_contents($akMap . '/he_ak.json') : null;
$oudK = is_file($akMap . '/he_ak_kosten.json') ? file_get_contents($akMap . '/he_ak_kosten.json') : null;
$stemDir = $akMap . '/film_stem';
$hadStemDir = is_dir($stemDir);

register_shutdown_function(function () use ($akMap, $oudAk, $oudK, $stemDir, $hadStemDir) {
  if ($oudAk === null) @unlink($akMap . '/he_ak.json'); else file_put_contents($akMap . '/he_ak.json', $oudAk);
  if ($oudK === null) @unlink($akMap . '/he_ak_kosten.json'); else file_put_contents($akMap . '/he_ak_kosten.json', $oudK);
  if (!$hadStemDir && is_dir($stemDir)) @exec('rm -rf ' . escapeshellarg($stemDir));
});

$nepSleutel = 'AIzaSyMockFilmStemKey1234567890abcdef';
file_put_contents($akMap . '/he_ak.json', json_encode(['g' => $nepSleutel]));
@unlink($akMap . '/he_ak_kosten.json');
if (is_dir($stemDir)) @exec('rm -rf ' . escapeshellarg($stemDir));

$nepMp3 = "ID3\x03\x00\x00\x00\x00\x00\x00" . str_repeat("\xFF\xFB\x90\x00" . str_repeat("\x00", 60), 8);
$mockFout = false;
$aanroepen = 0;

$GLOBALS['AK_WEB_TEST'] = function ($url, $kop, $lichaam, $tijd, $max = 6000000) use ($nepMp3, &$mockFout, &$aanroepen) {
  $aanroepen++;
  if ($mockFout === 'net') return [0, ''];
  if ($mockFout === '500') return [500, '{"error":{"message":"fail"}}'];
  $req = json_decode((string)$lichaam, true);
  if (strpos($url, FILM_STEM_MODEL . ':generateContent') === false) return [404, '{}'];
  return [200, json_encode([
    'candidates' => [[
      'content' => ['parts' => [['inlineData' => ['mimeType' => 'audio/mpeg', 'data' => base64_encode($nepMp3)]]]],
      'finishReason' => 'STOP',
    ]],
    'usageMetadata' => ['promptTokenCount' => 40, 'candidatesTokenCount' => 200, 'cachedContentTokenCount' => 0],
  ])];
};

$checks = 0;
$fouten = [];
$ok = function ($cond, $msg) use (&$checks, &$fouten) {
  $checks++;
  if (!$cond) $fouten[] = $msg;
};

// 1. Zonder stemmen: lege lijst, film werkt op tekst
$st = film_stem_status('wasmachine');
$ok($st['ai'] === true && $st['model'] === FILM_STEM_MODEL, 'Status model/ai fout');
$ok($st['max_euro'] === 2.00 && $st['maand_euro'] == 0.0, 'Beginstand kosten niet 0');
$ok(count($st['talen']) === 5 && count($st['stemmen']) === 2, 'Talen of stemmen aantal fout');

// 2. Vergelijk 2 stemmen in alle 5 talen en kies 1 stem per taal
foreach (array_keys(FILM_STEM_TALEN) as $taal) {
  foreach (array_keys(FILM_STEM_STEMMEN) as $stem) {
    $r = film_stem_maak($taal, $stem, film_stem_proefzin($taal));
    $ok(!empty($r['ok']) && $r['mime'] === 'audio/mpeg' && $r['bytes'] === strlen($nepMp3), "Proef $taal/$stem mislukt");
    $ok(strpos(json_encode($r), $nepSleutel) === false, "Sleutel gelekt bij $taal/$stem");
  }
  $k = film_stem_kies('wasmachine', $taal, 'Kore');
  $ok(!empty($k['ok']) && $k['film_stem']['per_taal'][$taal]['stem'] === 'Kore', "Stem kiezen voor $taal mislukt");
}

// 3. Per zin goedkeuren, opnieuw maken, wissen
$r1 = film_stem_maak('nl', 'Kore', 'Ik ben John. In steden in Afrika wassen veel mensen met de hand.');
$g1 = film_stem_keur_goed('wasmachine', 'nl', 1, $r1['data'], 'Kore');
$ok(!empty($g1['ok']), 'Goedkeuren zin 1 mislukt');
$ok($g1['film_stem']['per_taal']['nl']['bytes'] === strlen($nepMp3), 'Opgeslagen bytes zin 1 klopt niet');
$ok(is_file($akMap . '/film_stem/wasmachine/nl/z01.mp3'), 'z01.mp3 niet aangemaakt');

// 4. Limiet van 700 kB per taal afdwingen
$grootMp3 = "ID3\x03\x00\x00\x00\x00\x00\x00" . str_repeat("\x00", 720000);
$gVol = film_stem_keur_goed('wasmachine', 'nl', 2, base64_encode($grootMp3), 'Kore');
$ok(empty($gVol['ok']) && $gVol['fout'] === 'stemvol', '700 kB grens niet afgedwongen: ' . json_encode($gVol));

// Wis zin 1
$w1 = film_stem_wis_zin('wasmachine', 'nl', 1);
$ok(!empty($w1['ok']) && !is_file($akMap . '/film_stem/wasmachine/nl/z01.mp3'), 'Wissen zin 1 mislukt');

// 5. Kosten meegeteld in Kosten van Ama en Kofi (ak_kosten)
$kosten = ak_kosten();
$ok(is_array($kosten) && $kosten['vragen'] >= 11 && $kosten['euro'] > 0, 'Kosten niet meegeteld in ak_kosten: ' . json_encode($kosten));
$ok(film_stem_maand_euro() > 0, 'Maandbedrag film_stem is 0 na aanroepen');

// 6. Vaste maandgrens € 2,00 afdwingen
ak_bestand('he_ak_kosten', function (&$boek) {
  $maand = substr(ak_vandaag(), 0, 7);
  $boek['film_stem'][$maand] = 2.00;
  return true;
});
$voorAanroepen = $aanroepen;
$rGrens = film_stem_maak('nl', 'Kore', 'Test boven de grens.');
$ok(empty($rGrens['ok']) && $rGrens['fout'] === 'stemgrens', '€ 2,00 grens niet afgedwongen: ' . json_encode($rGrens));
$ok($aanroepen === $voorAanroepen, 'Google toch aangeroepen boven € 2,00 grens!');

// 7. Foutafhandeling zonder sleutel en bij Google-storing
ak_bestand('he_ak_kosten', function (&$boek) {
  $maand = substr(ak_vandaag(), 0, 7);
  $boek['film_stem'][$maand] = 0.0;
  return true;
});
$mockFout = 'net';
$rNet = film_stem_maak('nl', 'Kore', 'Test netwerkfout.');
$ok(empty($rNet['ok']) && $rNet['fout'] === 'akweg', 'Netwerkfout verkeerd afgehandeld');
$mockFout = '500';
$r500 = film_stem_maak('nl', 'Kore', 'Test serverfout.');
$ok(empty($r500['ok']) && $r500['fout'] === 'stemweg', 'Serverfout verkeerd afgehandeld');

file_put_contents($akMap . '/he_ak.json', json_encode([]));
$rGeen = film_stem_maak('nl', 'Kore', 'Test zonder sleutel.');
$ok(empty($rGeen['ok']) && $rGeen['fout'] === 'stemgeenai', 'Ontbrekende sleutel niet herkend');

// 8. Lichte formaten uit de browser (Ogg/Opus, WebM/Opus, MP4/AAC) accepteren en mime bewaren
$nepOgg = "OggS\x00\x02" . str_repeat("\x00", 180);
$gOgg = film_stem_keur_goed('wasmachine', 'nl', 2, base64_encode($nepOgg), 'Kore');
$ok(!empty($gOgg['ok']) && ($gOgg['film_stem']['per_taal']['nl']['zinnen']['2']['mime'] ?? '') === 'audio/ogg', 'Ogg/Opus goedkeuren mislukt: ' . json_encode($gOgg));
$nepWebm = "\x1A\x45\xDF\xA3" . str_repeat("\x00", 180);
$gWebm = film_stem_keur_goed('wasmachine', 'nl', 3, base64_encode($nepWebm), 'Kore');
$ok(!empty($gWebm['ok']) && ($gWebm['film_stem']['per_taal']['nl']['zinnen']['3']['mime'] ?? '') === 'audio/webm', 'WebM/Opus goedkeuren mislukt: ' . json_encode($gWebm));
$nepMp4 = "\x00\x00\x00\x18ftypM4A " . str_repeat("\x00", 180);
$gMp4 = film_stem_keur_goed('wasmachine', 'nl', 4, base64_encode($nepMp4), 'Kore');
$ok(!empty($gMp4['ok']) && ($gMp4['film_stem']['per_taal']['nl']['zinnen']['4']['mime'] ?? '') === 'audio/mp4', 'MP4/AAC goedkeuren mislukt: ' . json_encode($gMp4));
$pcmRes = film_stem_pcm_naar_mp3(str_repeat("\x00\x00", 24000));
$ok(is_array($pcmRes) && in_array($pcmRes[0], ['audio/mpeg', 'audio/wav'], true) && strlen($pcmRes[1]) > 44, 'PCM omzetting faalde');

// Controleer dat beheer/index.html het blok, de compressie en de waarschuwing voor 149 bevat
$beheerHtml = (string)file_get_contents(dirname(__DIR__) . '/beheer/index.html');
$ok(strpos($beheerHtml, 'Stem voor de film') !== false && strpos($beheerHtml, 'stemgrens:') !== false && strpos($beheerHtml, 'stemvol:') !== false, 'beheer/index.html mist Stem voor de film of foutteksten');
$ok(strpos($beheerHtml, 'lame.min.js') !== false && strpos($beheerHtml, 'stem_licht.js') !== false && strpos($beheerHtml, 'Nog niet inspreken') !== false && strpos($beheerHtml, 'opdracht 149') !== false, 'beheer/index.html mist lame.min.js, stem_licht.js of waarschuwing voor opdracht 149');
$ok(is_file(dirname(__DIR__) . '/beheer/stem_licht.js') && is_file(dirname(__DIR__) . '/beheer/lame.min.js'), 'beheer/stem_licht.js of beheer/lame.min.js ontbreekt');
$stemJs = (string)file_get_contents(dirname(__DIR__) . '/beheer/stem_licht.js');
$ok(strpos($stemJs, 'Mp3Encoder') !== false && strpos($stemJs, 'audio/ogg') === false && strpos($stemJs, 'audio/webm') === false, 'stem_licht.js moet universele MP3 maken (geen Ogg/WebM voor iPhone-compatibiliteit)');

if ($fouten) {
  fwrite(STDERR, "FOUTEN (" . count($fouten) . "):\n- " . implode("\n- ", $fouten) . "\n");
  exit(1);
}
echo "film_stem_test.php: ALLE $checks CHECKS GESLAAGD (5 talen, 2 stemmen, Ogg/WebM/MP4, 700 kB-grens, € 2/mnd-grens, ak_kosten).\n";
