<?php
/**
 * Test voor WhatsApp Cloud API met een nagemaakte Meta en nagemaakte Gemini (opdracht 142):
 * - Draait zonder netwerk of sockets (werkt onder seccomp in tests/alles.py).
 * - Alle 11 foutgevallen van Meta (proef, aanzetten, versturen): altijd gewoon Nederlands met Meta-knopnaam,
 *   nooit een kale foutcode, nooit een sleutel of geheim in melding of log.
 * - Controle dat beheer/index.html (FT) alle foutcodes kent zonder kale codes.
 * - 10 hele gesprekken met Ama en Kofi via nagemaakte WhatsApp in 5 talen (nl, en, fr, es, sw),
 *   met gevaar, klacht, prijs, plaatje en spraakbericht.
 */
putenv('HE_WA_TEST=http://127.0.0.1:18999');
putenv('HE_AK_TEST=http://127.0.0.1:18999');
require_once dirname(__DIR__) . '/wash/ak_wa.php';

$mockMode = 'ok';
$mockLog = [];

$GLOBALS['AK_WEB_TEST'] = function ($url, $kop, $lichaam, $tijd, $max = 6000000) use (&$mockMode, &$mockLog) {
  $uri = (string)parse_url($url, PHP_URL_PATH);
  $qs = (string)parse_url($url, PHP_URL_QUERY);
  if ($qs !== '') $uri .= '?' . $qs;
  $body = (string)($lichaam ?? '');
  $mockLog[] = ['u' => $uri, 'b' => $body];

  if ($mockMode === 'net_weg') return [0, ''];

  // Nagemaakte Gemini API
  if (strpos($uri, '/v1beta/models') === 0) {
    if (strpos($uri, ':generateContent') !== false) {
      $raw = strtolower($body);
      $txt = 'Ik help je graag verder met Happy Electra. Wat wil je precies weten?';
      if (strpos($raw, 'kiswahili') !== false || strpos($raw, 'habari') !== false || strpos($raw, 'mashine') !== false) {
        $txt = 'Karibu Happy Electra! Mashine ya kufulia inakodishwa kwa bei nafuu. Una swali gani lingine?';
      } elseif (strpos($raw, 'espa') !== false || strpos($raw, 'precio') !== false || strpos($raw, 'queja') !== false) {
        $txt = 'Hola, gracias por escribir a Happy Electra. Te ayudo con tu consulta sobre la lavadora.';
      } elseif (strpos($raw, 'fran') !== false || strpos($raw, 'bonjour') !== false) {
        $txt = 'Bonjour, merci pour votre message a Happy Electra. Je suis la pour vous aider.';
      } elseif (strpos($raw, 'english') !== false || strpos($raw, 'complaint') !== false || strpos($raw, 'broken') !== false || strpos($raw, 'inline_data') !== false) {
        $txt = 'Thank you for your message to Happy Electra. We hear your question and can help you step by step.';
      }
      return [200, json_encode([
        'candidates' => [['content' => ['parts' => [['text' => $txt]]], 'finishReason' => 'STOP']],
        'usageMetadata' => ['promptTokenCount' => 120, 'candidatesTokenCount' => 25, 'cachedContentTokenCount' => 0],
      ])];
    }
    return [200, json_encode(['models' => [['name' => 'models/gemini-2.5-flash']]])];
  }

  // Nagemaakte Meta media download
  if (strpos($uri, '/media/audio_ok.ogg') === 0) {
    return [200, str_repeat("OggS\x00\x02", 40)];
  }

  // Foutscenario's
  if ($mockMode === '503') return [503, json_encode(['error' => ['message' => 'Service unavailable', 'code' => 131000]])];
  if ($mockMode === 'verkeerde_sleutel') return [401, json_encode(['error' => ['message' => 'Invalid OAuth access token - Cannot parse access token', 'code' => 190]])];
  if ($mockMode === 'verlopen_sleutel') return [401, json_encode(['error' => ['message' => 'Error validating access token: Session has expired', 'code' => 190, 'error_subcode' => 463]])];
  if ($mockMode === 'andere_app') return [403, json_encode(['error' => ['message' => 'Application does not have permission for this action', 'code' => 10]])];
  if ($mockMode === 'verkeerd_geheim' && strpos($uri, 'appsecret_proof=') !== false) {
    return [400, json_encode(['error' => ['message' => 'Invalid appsecret_proof provided in the API argument', 'code' => 190]])];
  }
  if ($mockMode === 'niet_aangemeld' && strpos($uri, '/messages') !== false) {
    return [400, json_encode(['error' => ['message' => 'Account not registered', 'code' => 133010]])];
  }
  if ($mockMode === 'niet_aangemeld_veld' && strpos($uri, 'fields=') !== false) {
    return [200, json_encode(['display_phone_number' => '+31 6 12345678', 'verified_name' => 'Happy Electra', 'name_status' => 'APPROVED', 'code_verification_status' => 'NOT_VERIFIED', 'platform_type' => 'NOT_APPLICABLE'])];
  }
  if ($mockMode === 'gewone_wa' && strpos($uri, '/register') !== false) {
    return [400, json_encode(['error' => ['message' => 'Phone number is already registered on WhatsApp', 'code' => 136024]])];
  }
  if ($mockMode === 'verkeerde_pin' && strpos($uri, '/register') !== false) {
    return [400, json_encode(['error' => ['message' => 'Two step verification PIN mismatch', 'code' => 133005]])];
  }
  if ($mockMode === 'geen_betaalwijze' && (strpos($uri, '/messages') !== false || strpos($uri, '/register') !== false)) {
    return [400, json_encode(['error' => ['message' => 'Business eligibility payment issue', 'code' => 131042]])];
  }
  if ($mockMode === 'niet_live' && strpos($uri, '/app?') !== false) {
    return [200, json_encode(['id' => '998877665544', 'is_live' => false])];
  }
  if ($mockMode === 'niet_live_send' && strpos($uri, '/messages') !== false) {
    return [400, json_encode(['error' => ['message' => 'Recipient phone number not in allowed list', 'code' => 131030]])];
  }
  if ($mockMode === 'naam_afgekeurd' && strpos($uri, 'fields=') !== false) {
    return [200, json_encode(['display_phone_number' => '+31 6 12345678', 'verified_name' => 'Happy Electra', 'name_status' => 'DECLINED', 'code_verification_status' => 'VERIFIED', 'platform_type' => 'CLOUD_API'])];
  }
  if ($mockMode === 'naam_afgekeurd_code' && strpos($uri, '/register') !== false) {
    return [400, json_encode(['error' => ['message' => 'Display name not approved', 'code' => 136025]])];
  }
  if ($mockMode === 'te_veel' && strpos($uri, '/messages') !== false) {
    return [429, json_encode(['error' => ['message' => 'Rate limit hit', 'code' => 130429]])];
  }

  // Happy path endpoints
  if (strpos($uri, '/v25.0/111222333444/messages') === 0) return [200, json_encode(['messaging_product' => 'whatsapp', 'messages' => [['id' => 'wamid.mock.1']]])];
  if (strpos($uri, '/v25.0/111222333444/register') === 0) return [200, json_encode(['success' => true])];
  if (strpos($uri, '/v25.0/111222333444?') === 0) {
    $pt = in_array($mockMode, ['gewone_wa', 'verkeerde_pin', 'naam_afgekeurd_code', 'geen_betaalwijze'], true) ? 'NOT_APPLICABLE' : 'CLOUD_API';
    return [200, json_encode(['id' => '111222333444', 'display_phone_number' => '+31 6 12345678', 'verified_name' => 'Happy Electra', 'name_status' => 'APPROVED', 'code_verification_status' => 'VERIFIED', 'platform_type' => $pt])];
  }
  if (strpos($uri, '/v25.0/555666777888/phone_numbers') === 0) return [200, json_encode(['data' => [['id' => '111222333444']]])];
  if (strpos($uri, '/v25.0/app?') === 0) return [200, json_encode(['id' => '998877665544', 'is_live' => true])];
  if (strpos($uri, '/v25.0/998877665544/subscriptions') === 0) return [200, json_encode(['success' => true])];
  if (strpos($uri, '/v25.0/555666777888/subscribed_apps') === 0) return [200, json_encode(['success' => true])];
  if (strpos($uri, '/v25.0/777888999000?') === 0) return [200, json_encode(['url' => 'http://127.0.0.1:18999/media/audio_ok.ogg', 'file_size' => 12000, 'mime_type' => 'audio/ogg'])];
  if (strpos($uri, '/v25.0/777888999001?') === 0) return [200, json_encode(['url' => 'http://127.0.0.1:18999/media/audio_ok.ogg', 'file_size' => 550000, 'mime_type' => 'audio/ogg'])];

  return [404, json_encode(['error' => ['message' => 'Unknown mock route: ' . $uri, 'code' => 100]])];
};

$checks = 0;
$fouten = [];
$ok = function ($cond, $msg) use (&$checks, &$fouten) {
  $checks++;
  if (!$cond) $fouten[] = $msg;
};

$token = 'EAA' . str_repeat('AbCdEfGhIj1234567890', 4);
$secret = '0123456789abcdef0123456789abcdef';
$pidWa = '111222333444';
$waba = '555666777888';

$basisStand = [
  'g' => 'AIzaSyMockKeyForTestingOnly1234567890',
  'wa' => ['t' => $token, 'p' => $pidWa, 'b' => $waba, 'a' => $secret, 'v' => 'verifytoken123456', 'aan' => 1, 'm' => 1000, 'n' => 'Happy Electra', 'nr' => '+31 6 12345678'],
];
$akMap = ak_map();
$oudAk = is_file($akMap . '/he_ak.json') ? file_get_contents($akMap . '/he_ak.json') : null;
$oudAks = is_file($akMap . '/he_ak_s.json') ? file_get_contents($akMap . '/he_ak_s.json') : null;
register_shutdown_function(function () use ($akMap, $oudAk, $oudAks) {
  if ($oudAk === null) @unlink($akMap . '/he_ak.json'); else file_put_contents($akMap . '/he_ak.json', $oudAk);
  if ($oudAks === null) @unlink($akMap . '/he_ak_s.json'); else file_put_contents($akMap . '/he_ak_s.json', $oudAks);
});
file_put_contents($akMap . '/he_ak.json', json_encode($basisStand));
@unlink($akMap . '/he_ak_s.json');

/* ---------- 1. Alle 11 Meta-foutgevallen ---------- */
$testStuur = function ($mode, $verwacht) use (&$mockMode, $basisStand, $ok, $token, $secret) {
  $mockMode = $mode;
  $v = ['wa' => ['wie' => 't1', 'naar' => '31611112222', 'bs' => false, 'id' => 'm1']];
  $res = ak_wa_stuur($basisStand, $v, ['type' => 'text', 'text' => ['body' => 'test']]);
  $ok($res === false, "stuur($mode) had false moeten geven");
  $st = ak_stand();
  $mis = isset($st['mis'][1]) ? $st['mis'][1] : '';
  $verwachtTekst = ak_wa_fout_tekst($verwacht);
  $ok($mis === $verwachtTekst, "stuur($mode): mis='$mis' verwacht='$verwachtTekst'");
  $ok(strpos($mis, $token) === false && strpos($mis, $secret) === false, "stuur($mode): sleutel gelekt in mis");
  $ok(!preg_match('/\b(190|131042|133005|133010|136025|136024|2494064|130429|131056|131030|429|503)\b/', $mis), "stuur($mode): kale code in mis: $mis");
};

// 1. Verkeerde sleutel
$mockMode = 'verkeerde_sleutel';
$r = ak_wa_proef($token, $pidWa, $waba, $secret);
$ok($r[0] === 'wasleutel', '1. verkeerde sleutel: kreeg ' . $r[0]);

// 2. Verlopen sleutel
$mockMode = 'verlopen_sleutel';
$r = ak_wa_proef($token, $pidWa, $waba, $secret);
$ok($r[0] === 'waverlopen', '2. verlopen sleutel: kreeg ' . $r[0]);

// 3. Sleutel van een andere app (+ verkeerd app-geheim)
$mockMode = 'andere_app';
$r = ak_wa_proef($token, $pidWa, $waba, $secret);
$ok($r[0] === 'waandereapp', '3a. sleutel andere app: kreeg ' . $r[0]);
$mockMode = 'verkeerd_geheim';
$r = ak_wa_proef($token, $pidWa, $waba, $secret);
$ok($r[0] === 'wageheim', '3b. verkeerd app-geheim: kreeg ' . $r[0]);

// 4. Nummer nog niet aangemeld
$mockMode = 'niet_aangemeld_veld';
$r = ak_wa_proef($token, $pidWa, $waba, $secret);
$ok($r[0] === 'wanietklaar', '4a. nummer niet bevestigd: kreeg ' . $r[0]);
$testStuur('niet_aangemeld', 'wanietklaar');

// 5. Nummer met nog een gewone WhatsApp
$mockMode = 'gewone_wa';
$r = ak_wa_aan($basisStand);
$ok($r === 'wagewonewa', '5. gewone WhatsApp op nummer: kreeg ' . $r);

// 6. Verkeerde code van 6 cijfers (PIN)
$mockMode = 'verkeerde_pin';
$r = ak_wa_aan($basisStand);
$ok($r === 'wapin', '6. verkeerde 6-cijferige code: kreeg ' . $r);

// 7. Geen betaalwijze
$mockMode = 'geen_betaalwijze';
$r = ak_wa_aan($basisStand);
$ok($r === 'wabetaal', '7a. geen betaalwijze bij aanmelden: kreeg ' . $r);
$testStuur('geen_betaalwijze', 'wabetaal');

// 8. App niet gepubliceerd
$mockMode = 'niet_live';
$r = ak_wa_aan($basisStand);
$ok($r === 'wanietlive', '8a. app niet gepubliceerd bij aanzetten: kreeg ' . $r);
$testStuur('niet_live_send', 'wanietlive');

// 9. Naam afgekeurd
$mockMode = 'naam_afgekeurd';
$r = ak_wa_proef($token, $pidWa, $waba, $secret);
$ok($r[0] === 'wanaamaf', '9a. naam afgekeurd bij proef: kreeg ' . $r[0]);
$mockMode = 'naam_afgekeurd_code';
$r = ak_wa_aan($basisStand);
$ok($r === 'wanaamaf', '9b. naam afgekeurd bij register: kreeg ' . $r);

// 10. Te veel berichten
$testStuur('te_veel', 'wateveel');

// 11. Meta antwoordt niet (503 + geen antwoord)
$testStuur('503', 'waweg');
$mockMode = 'net_weg';
$r = ak_wa_proef($token, $pidWa, $waba, $secret);
$ok($r[0] === 'waweg', '11b. Meta niet bereikbaar: kreeg ' . $r[0]);

/* ---------- 2. Controleer FT in beheer/index.html en alle foutteksten ---------- */
$beheerHtml = (string)file_get_contents(dirname(__DIR__) . '/beheer/index.html');
$alleCodes = ['wasleutel','waverlopen','waandereapp','wageheim','wanummer','wanietklaar','wagewonewa','wapin','wabetaal','wanietlive','wanaamaf','wateveel','waweg','waaanmeld','wakoppel'];
foreach ($alleCodes as $fc) {
  $t = ak_wa_fout_tekst($fc);
  $ok(strlen($t) > 30, "Fouttekst te kort voor $fc");
  $ok(!preg_match('/\b(190|131042|133005|133010|136025|136024|2494064|130429|131056|131030|429|503)\b/', $t), "Kale code in fouttekst $fc: $t");
  $ok(strpos($beheerHtml, $fc . ':"') !== false, "FT in beheer/index.html mist $fc");
}
$ok(strpos($beheerHtml, 'Klaarzetten voordat je begint') !== false, 'Klaarzetten-lijst mist in beheer/index.html');

/* ---------- 3. Happy path setup ---------- */
$mockMode = 'ok';
$r = ak_wa_proef($token, $pidWa, $waba, $secret);
$ok($r[0] === '' && $r[1] === 'Happy Electra' && $r[2] === '+31 6 12345678', 'Happy path proef faalde: ' . json_encode($r));
$r = ak_wa_aan($basisStand);
$ok($r === '', 'Happy path aanzetten faalde: ' . $r);

/* ---------- 4. 10 hele gesprekken in 5 talen (gevaar, klacht, prijs, plaatje, spraakbericht) ---------- */
$gesprekken = [
  ['nr' => '31610000001', 'naam' => '1. NL prijs wasmachine', 'berichten' => [
    ['id' => 'w1a', 'type' => 'text', 'text' => ['body' => 'Hallo']],
    ['id' => 'w1b', 'type' => 'text', 'text' => ['body' => 'Wat kost de wasmachine huren?']],
  ]],
  ['nr' => '447700900002', 'naam' => '2. EN klacht + Meer + Ask John', 'berichten' => [
    ['id' => 'w2a', 'type' => 'text', 'text' => ['body' => 'Hello, I have a complaint, the machine stopped working']],
    ['id' => 'w2b', 'type' => 'interactive', 'interactive' => ['button_reply' => ['id' => 'meer', 'title' => 'More']]],
    ['id' => 'w2c', 'type' => 'interactive', 'interactive' => ['list_reply' => ['id' => 'john', 'title' => 'Ask John']]],
  ]],
  ['nr' => '224620000003', 'naam' => '3. FR gevaar (stroom/rook)', 'berichten' => [
    ['id' => 'w3a', 'type' => 'text', 'text' => ['body' => 'Bonjour, il y a de la fumée et du feu sur la machine!']],
  ]],
  ['nr' => '34600000004', 'naam' => '4. ES prijs + taalkeuze', 'berichten' => [
    ['id' => 'w4a', 'type' => 'text', 'text' => ['body' => 'Hola, cuanto cuesta alquilar la lavadora?']],
    ['id' => 'w4b', 'type' => 'interactive', 'interactive' => ['button_reply' => ['id' => 'taal', 'title' => 'Otro idioma']]],
    ['id' => 'w4c', 'type' => 'interactive', 'interactive' => ['list_reply' => ['id' => 'l:es', 'title' => 'Español']]],
  ]],
  ['nr' => '255712000005', 'naam' => '5. SW taken en vergoeding', 'berichten' => [
    ['id' => 'w5a', 'type' => 'text', 'text' => ['body' => 'Habari, naweza kupata malipo vipi kwa kazi?']],
    ['id' => 'w5b', 'type' => 'text', 'text' => ['body' => 'kazi']],
  ]],
  ['nr' => '31610000006', 'naam' => '6. NL plaatje met onderschrift', 'berichten' => [
    ['id' => 'w6a', 'type' => 'text', 'text' => ['body' => 'kofi']],
    ['id' => 'w6b', 'type' => 'image', 'image' => ['id' => 'img1', 'caption' => 'Hier is een foto van mijn werkplaats, wat vind je ervan?']],
  ]],
  ['nr' => '254712000007', 'naam' => '7. EN spraakbericht (audio/ogg)', 'berichten' => [
    ['id' => 'w7a', 'type' => 'audio', 'audio' => ['id' => '777888999000', 'mime_type' => 'audio/ogg; codecs=opus']],
  ]],
  ['nr' => '221770000008', 'naam' => '8. FR spraakbericht te lang + tekst', 'berichten' => [
    ['id' => 'w8a', 'type' => 'audio', 'audio' => ['id' => '777888999001', 'mime_type' => 'audio/ogg']],
    ['id' => 'w8b', 'type' => 'text', 'text' => ['body' => 'Bonjour, combien coûte la location par semaine ?']],
  ]],
  ['nr' => '34600000009', 'naam' => '9. ES klacht + gevaar (shock)', 'berichten' => [
    ['id' => 'w9a', 'type' => 'text', 'text' => ['body' => 'Tengo una queja, siento una descarga electrica en la maquina']],
  ]],
  ['nr' => '255712000010', 'naam' => '10. SW prijs + plaatje + Meer', 'berichten' => [
    ['id' => 'w10a', 'type' => 'text', 'text' => ['body' => 'Bei ya mashine ya kufulia ni ngapi?']],
    ['id' => 'w10b', 'type' => 'image', 'image' => ['id' => 'img2', 'caption' => 'Picha ya kiwanja changu']],
    ['id' => 'w10c', 'type' => 'interactive', 'interactive' => ['button_reply' => ['id' => 'meer', 'title' => 'Zaidi']]],
  ]],
];

$mockLog = [];
foreach ($gesprekken as $g) {
  $voor = count($mockLog);
  foreach ($g['berichten'] as $m) {
    $m['from'] = $g['nr'];
    $m['timestamp'] = (string)time();
    $u = ak_wa_om($m, []);
    $ok($u !== null, $g['naam'] . ': ak_wa_om gaf null voor ' . $m['id']);
    if ($u) ak_werk($basisStand, $u);
  }
  $ok(count($mockLog) > $voor, $g['naam'] . ': geen enkel uitgaand bericht naar Meta');
}

// Controleer dat er nergens een sleutel of geheim in de uitgaande berichten staat
$logInhoud = json_encode($mockLog);
$ok(strpos($logInhoud, $token) === false && strpos($logInhoud, $secret) === false, 'Sleutel of geheim gelekt in uitgaande berichten!');
$ok(ak_wa_teller() >= 10, 'WhatsApp-teller telt niet goed: ' . ak_wa_teller());

/* ---------- 5. Aflever-status (opdracht 150: Publish en Proef na het aanzetten) ---------- */
ak_wa_status(['status' => 'failed', 'errors' => [['code' => 131030, 'message' => 'Recipient phone number not in allowed list']]]);
$stFail = ak_stand();
$ok(!empty($stFail['wa']['proef']['mislukt'][1]) && strpos($stFail['wa']['proef']['mislukt'][1], 'Publish') !== false, 'Mislukte aflevering niet opgeslagen in wa.proef');
$ok(!preg_match('/\b131030\b/', (string)($stFail['wa']['proef']['mislukt'][1] ?? '')), 'Kale foutcode in wa.proef.mislukt');
ak_wa_status(['status' => 'delivered']);
$stDel = ak_stand();
$ok(!empty($stDel['wa']['proef']['afgeleverd']) && empty($stDel['wa']['proef']['mislukt']), 'Afgeleverd-status niet opgeslagen of mislukt niet gewist');
$ok(strpos($beheerHtml, 'Proef na het aanzetten') !== false && strpos($beheerHtml, 'Kijk eerst bij Publish') !== false && strpos($beheerHtml, 'Meta kan erom vragen') !== false, 'beheer/index.html mist Publish-proef of betaalwijze-tekst');

if ($fouten) {
  fwrite(STDERR, "FOUTEN (" . count($fouten) . "):\n- " . implode("\n- ", $fouten) . "\n");
  exit(1);
}
echo "wa_meta_test.php: ALLE $checks CHECKS GESLAAGD (11 Meta-fouten + setup + 10 gesprekken in 5 talen + afleverproef).\n";
