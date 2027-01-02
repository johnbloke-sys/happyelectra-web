<?php
/* Ama en Kofi op WhatsApp, via de officiële WhatsApp Cloud API van Meta (John 27-12-2026). Hoort bij ak.php: zelfde kennis, zelfde regels, zelfde controle.
 * - Meta stuurt elk bericht naar dit bestand. Alleen met een geldige handtekening, gemaakt met het geheim van de app.
 * - De sleutels vult John zelf in op zijn dashboard. Ze staan buiten de webmap (he_ak.json), nooit in deze code.
 * - Bewaard: hetzelfde als op Telegram. Geen nummer, geen naam, geen opname. Het gesprek staat onder een onleesbare code en is na 24 uur weg.
 * - WhatsApp kost geld na de gratis berichten van de maand. Daarom een vaste grens per maand: daarna sturen we niets meer en krijgt John een seintje.
 * - WhatsApp toont hooguit 3 knoppen. De rest staat achter de knop Meer.
 */
require_once __DIR__ . '/ak.php';

function ak_wa_basis() { return ak_test('HE_WA_TEST') ?: 'https://graph.facebook.com'; }
function ak_wa_vraag($sleutel, $pad, $p = null, $tijd = 15) { // geeft [code, inhoud]; een lege $p is ophalen
  $k = ['Authorization: Bearer ' . $sleutel]; if ($p !== null) $k[] = 'Content-Type: application/json';
  $r = ak_web(ak_wa_basis() . '/v25.0/' . $pad, $k, $p === null ? null : json_encode($p, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE), $tijd);
  $j = json_decode($r[1], true); return [$r[0], is_array($j) ? $j : []];
}
function ak_wa_klaar($s) { return !empty($s['g']) && !empty($s['wa']['t']) && !empty($s['wa']['p']) && !empty($s['wa']['a']) && !empty($s['wa']['b']); }
function ak_wa_max($s) { return isset($s['wa']['m']) && (int)$s['wa']['m'] > 0 ? (int)$s['wa']['m'] : 1000; }
function ak_wa_teller() { $G = json_decode((string)@file_get_contents(ak_map() . '/he_ak_s.json'), true); return is_array($G) && isset($G['wam']['d']) && $G['wam']['d'] === gmdate('Y-m') ? (int)$G['wam']['n'] : 0; }

/* ---------- versturen ---------- */
function ak_wa_tekst($k, $L) { static $W = [
  'meer' => ['Meer', 'More', 'Plus', 'Más', 'Zaidi'], 'kies' => ['Kies', 'Choose', 'Choisir', 'Elegir', 'Chagua'], 'wat' => ['Wat wil je doen?', 'What would you like to do?', 'Que voulez-vous faire ?', '¿Qué quieres hacer?', 'Unataka kufanya nini?'],
  'taal' => ['Andere taal', 'Another language', 'Autre langue', 'Otro idioma', 'Lugha nyingine'],
  'john' => ['Je gaat nu naar John zelf. Hij leest je bericht en ziet je nummer.', 'You now go to John himself. He reads your message and sees your number.', 'Vous allez maintenant chez John lui-même. Il lit votre message et voit votre numéro.', 'Ahora vas a John en persona. Él lee tu mensaje y ve tu número.', 'Sasa unaenda kwa John mwenyewe. Atasoma ujumbe wako na kuona namba yako.']];
  $i = array_search($L, ['nl', 'en', 'fr', 'es', 'sw'], true); return $W[$k][$i === false ? 1 : $i]; }
function ak_wa_naar($v) { return $v['wa']['bs'] ? ['recipient' => $v['wa']['naar']] : ['to' => $v['wa']['naar']]; }
function ak_wa_fout_code($r, $standaard = 'waweg') {
  $http = isset($r[0]) ? (int)$r[0] : 0;
  if ($http === 0 || $http >= 500) return 'waweg';
  if ($http === 429) return 'wateveel';
  $err = isset($r[1]['error']) && is_array($r[1]['error']) ? $r[1]['error'] : [];
  $c = isset($err['code']) ? (int)$err['code'] : 0;
  $sub = isset($err['error_subcode']) ? (int)$err['error_subcode'] : 0;
  $msg = strtolower((string)(isset($err['message']) ? $err['message'] : '') . ' ' . (isset($err['error_data']['details']) ? $err['error_data']['details'] : ''));
  if ($c === 190) {
    if ($sub === 463 || $sub === 467 || strpos($msg, 'expired') !== false) return 'waverlopen';
    if (strpos($msg, 'appsecret_proof') !== false) return 'wageheim';
    return 'wasleutel';
  }
  if ($c === 100 && strpos($msg, 'appsecret_proof') !== false) return 'wageheim';
  if ($c === 133005) return 'wapin';
  if ($c === 133010) return 'wanietklaar';
  if (in_array($c, [136024, 2494064, 133006, 133000], true) || strpos($msg, 'already registered') !== false || strpos($msg, 'existing whatsapp') !== false) return 'wagewonewa';
  if ($c === 131042) return 'wabetaal';
  if ($c === 131030 || strpos($msg, 'development mode') !== false || strpos($msg, 'not live') !== false || strpos($msg, 'unpublished') !== false) return 'wanietlive';
  if ($c === 136025 || (strpos($msg, 'display name') !== false && (strpos($msg, 'declined') !== false || strpos($msg, 'rejected') !== false || strpos($msg, 'not approved') !== false))) return 'wanaamaf';
  if (in_array($c, [130429, 131056, 131048, 80007, 4], true)) return 'wateveel';
  if (in_array($c, [10, 200, 131005], true) || ($c === 100 && $sub === 33) || strpos($msg, 'different app') !== false || strpos($msg, 'permission') !== false || strpos($msg, 'not authorized') !== false) return 'waandereapp';
  if (in_array($c, [1, 2, 131000, 131016, 133004], true)) return 'waweg';
  return $standaard;
}
function ak_wa_fout_tekst($fout) { static $T = [
  'wasleutel'   => 'Deze toegangssleutel werkt niet. Ga in Meta Bedrijfsinstellingen naar System users, kies de systeemgebruiker en tik op Generate token. Kopieer de nieuwe vaste sleutel.',
  'waverlopen'  => 'Deze toegangssleutel is verlopen of was een tijdelijke sleutel. Ga in Meta Bedrijfsinstellingen naar System users, kies de systeemgebruiker en tik op Generate token voor een nieuwe vaste sleutel.',
  'waandereapp' => 'Deze sleutel hoort bij een andere app of mist rechten op dit WhatsApp-account. Ga in Meta Bedrijfsinstellingen naar System users, tik op Assign Assets en geef Full control op de juiste app en het WhatsApp-account.',
  'wageheim'    => 'Dit app-geheim hoort niet bij deze toegangssleutel. Open bij Meta de juiste app, ga naar App settings → Basic, tik op Show bij App secret en kopieer dat geheim.',
  'wanummer'    => 'Het telefoonnummer-ID en het berichtenaccount-ID horen niet bij elkaar of bij deze sleutel. Open bij Meta WhatsApp → Production setup (of API Setup) en kopieer beide nummers opnieuw.',
  'wanietklaar' => 'Dit telefoonnummer is bij Meta nog niet aangemeld. Open bij Meta WhatsApp → Production setup, tik op Add phone number en rond de sms- of belcode af.',
  'wagewonewa'  => 'Dit nummer staat nog op gewone WhatsApp of WhatsApp Business. Open WhatsApp op die telefoon, ga naar Instellingen → Account → Account verwijderen, wacht vijf minuten en tik bij Meta opnieuw op Add phone number.',
  'wapin'       => 'De pincode van 6 cijfers klopt niet met de pincode die al bij Meta op dit nummer staat. Open WhatsApp Manager → Phone numbers → Settings → Two-step verification, tik op Turn off two-step verification en tik hier opnieuw op Zet aan.',
  'wabetaal'    => 'Er staat nog geen geldige betaalwijze bij dit WhatsApp-account. Open Meta Business Suite → Billing & payments (of WhatsApp Manager → Add payment method), voeg een betaalwijze toe en probeer het opnieuw.',
  'wanietlive'  => 'De app bij Meta is nog niet gepubliceerd en staat nog in de teststand. Open je app bij Meta, ga naar Publish (of zet de schakelaar bovenaan van Development naar Live) en tik op Publish.',
  'wanaamaf'    => 'Meta heeft de weergavenaam van dit nummer afgekeurd. Open WhatsApp Manager → Phone numbers, tik naast de naam op Edit display name, kies een naam die bij Happy Electra past en wacht op goedkeuring.',
  'wateveel'    => 'Meta krijgt tijdelijk te veel berichten tegelijk of te snel naar hetzelfde nummer. Wacht een paar minuten; bij een volgend bericht gaat het vanzelf weer. Kijk bij aanhouden in WhatsApp Manager → Phone numbers.',
  'waweg'       => 'Meta (WhatsApp) antwoordt nu niet of heeft een tijdelijke storing. Wacht een paar minuten en probeer het opnieuw.',
  'waaanmeld'   => 'Meta wil dit nummer nog niet aanmelden. Open bij Meta WhatsApp → Production setup, controleer of het nummer is bevestigd en tik daarna hier opnieuw op Zet aan.',
  'wakoppel'    => 'Koppelen lukte niet vanzelf. Open bij Meta je app → WhatsApp → Configuration, tik op Edit bij Webhook, vul het adres en de controlecode hieronder in en zet messages aan.'
]; return isset($T[$fout]) ? $T[$fout] : $T['waweg']; }
function ak_wa_stuur($s, $v, $p) { // telt elk bericht; boven de grens gaat er niets weg
  $max = ak_wa_max($s); $wie = $v['wa']['wie']; $mag = ak_doe('he_ak_s', function (&$G) use ($max, $wie) { $d = gmdate('Y-m'); if (!isset($G['wam']['d']) || $G['wam']['d'] !== $d) $G['wam'] = ['d' => $d, 'n' => 0];
    if ($G['wam']['n'] >= $max) return ['vol', 0]; $dag = gmdate('Y-m-d'); $x = isset($G['tl'][$wie]) && $G['tl'][$wie]['d'] === $dag ? $G['tl'][$wie] : ['d' => $dag, 'n' => 0, 'w' => 0]; if ($x['w'] >= 80) return ['stil', 0]; $x['w']++; $G['tl'][$wie] = $x;
    $G['wam']['n']++; return ['ja', $G['wam']['n']]; });
  if (!$mag || $mag[0] !== 'ja') { if ($mag && $mag[0] === 'vol') he_alarm('akwavol', 'Ama en Kofi hebben op WhatsApp de grens van deze maand bereikt. Ze antwoorden daar nu niet meer.', 86400); return false; }
  if ($mag[1] === (int)floor($max * 0.8)) he_alarm('akwa80', 'Ama en Kofi hebben op WhatsApp 80 procent van de berichten van deze maand gebruikt.', 86400);
  $r = ak_wa_vraag($s['wa']['t'], $s['wa']['p'] . '/messages', ['messaging_product' => 'whatsapp', 'recipient_type' => 'individual'] + ak_wa_naar($v) + $p);
  if ($r[0] === 200) { ak_doe('he_ak', function (&$x) { if (isset($x['wa'])) { if (!isset($x['wa']['proef']) || !is_array($x['wa']['proef'])) $x['wa']['proef'] = []; $x['wa']['proef']['uit'] = time(); } return true; }); return true; }
  ak_doe('he_ak_s', function (&$G) { if (isset($G['wam']['n']) && $G['wam']['n'] > 0) $G['wam']['n']--; return true; }); // niet verstuurd is niet geteld
  $fout = ak_wa_fout_code($r, 'waweg'); $wat = ak_wa_fout_tekst($fout);
  ak_doe('he_ak', function (&$x) use ($wat) { $x['mis'] = [time(), $wat]; return true; }); he_alarm('akwastuk', 'Ama en Kofi op WhatsApp: ' . $wat); return false;
}
function ak_wa_knip($t, $n) { $t = trim((string)$t); return ak_len($t) > $n ? rtrim(ak_kort($t, $n - 1)) . '…' : $t; }
function ak_wa_knoppen($v) { // geeft [lijst?, [[tekst, code], ..]]
  $L = $v['L']; $meer = [ak_wa_tekst('meer', $L), 'meer']; $john = ['Ask John', 'john'];
  if (!empty($v['naar_ama'])) return [false, [[ak_ama_door_knop($L), $v['naar_ama']], $meer]];
  if (!empty($v['menu'])) { $r = $v['m']; if (count($r) < 10 && empty($v['geenjohn'])) $r[] = $john; return [true, array_slice($r, 0, 10)]; }
  $k = $v['k']; $c = $k[0][1];
  if ($c === 'ama') return [false, !empty($v['vraagjohn']) ? [$john, isset($v['coach']) && $v['coach'] === 'kofi' ? $k[0] : $k[1], $meer] : [$k[0], $k[1], $meer]];
  if ($k[2][1] === 'vast') return [false, !empty($v['vraagjohn']) ? [$john, $k[1], $meer] : [$c === 'taak' ? $meer : $k[0], $k[1], $k[2]]]; // stap van een taak: Andere taak staat dan achter Meer
  return [false, $k];
}
function ak_wa_bericht($s, $v, $tekst) {
  $tekst = str_replace('Vraag het John', 'Ask John', $tekst); if (ak_len($tekst) > 4000) $tekst = ak_kort($tekst, 4000);
  if (!empty($v['naarjohn'])) return ak_wa_stuur($s, $v, ['type' => 'interactive', 'interactive' => ['type' => 'cta_url', 'body' => ['text' => $tekst], 'action' => ['name' => 'cta_url', 'parameters' => ['display_text' => 'Ask John', 'url' => 'https://wa.me/31623164839']]]]);
  list($lijst, $k) = ak_wa_knoppen($v); if (!$lijst && isset($k[2][1]) && $k[2][1] === 'meer') { $h = ak_t()['Z'][$v['L']]['hulp']; $tekst = str_replace($h, ak_wa_tekst('meer', $v['L']) . ' → ' . $h, $tekst); } // die knop staat hier achter Meer
  $al = []; foreach ($k as $x) { if (ak_len($x[0]) > 20) $lijst = true; $al[$x[0]] = 1; } if (count($al) < count($k) || ak_len($tekst) > 1024) $lijst = true;
  if (!$lijst) { $b = []; foreach ($k as $x) $b[] = ['type' => 'reply', 'reply' => ['id' => $x[1], 'title' => $x[0]]];
    return ak_wa_stuur($s, $v, ['type' => 'interactive', 'interactive' => ['type' => 'button', 'body' => ['text' => $tekst], 'action' => ['buttons' => $b]]]); }
  $r = []; foreach ($k as $x) { $q = ['id' => $x[1], 'title' => ak_wa_knip($x[0], 24)]; if (ak_len($x[0]) > 24) $q['description'] = ak_wa_knip($x[0], 72); $r[] = $q; }
  return ak_wa_stuur($s, $v, ['type' => 'interactive', 'interactive' => ['type' => 'list', 'body' => ['text' => $tekst], 'action' => ['button' => ak_wa_tekst('kies', $v['L']), 'sections' => [['title' => ak_wa_tekst('kies', $v['L']), 'rows' => $r]]]]]);
}
function ak_wa_bezig($s, $v) { ak_wa_vraag($s['wa']['t'], $s['wa']['p'] . '/messages', ['messaging_product' => 'whatsapp', 'status' => 'read', 'message_id' => $v['wa']['id'], 'typing_indicator' => ['type' => 'text']], 6); } // telt niet als bericht
function ak_wa_plaatje($s, $v, $url, $bij) { return ak_wa_stuur($s, $v, ['type' => 'image', 'image' => ['link' => $url, 'caption' => $bij]]); }
function ak_wa_geluid($s, $id) { // geeft [geluid, te lang?]
  if (!preg_match('/^\d{5,40}$/D', $id)) return ['', false]; $q = ak_wa_vraag($s['wa']['t'], $id . '?phone_number_id=' . $s['wa']['p']); $url = isset($q[1]['url']) && is_string($q[1]['url']) ? $q[1]['url'] : '';
  if ($q[0] !== 200) return ['', false]; if (isset($q[1]['file_size']) && (int)$q[1]['file_size'] > 400000) return ['', true]; // ongeveer 1 minuut spraak
  $t = ak_test('HE_WA_TEST'); if (!preg_match('~^https://[a-z0-9.-]+\.fbsbx\.com/~D', $url) && !($t !== '' && strpos($url, $t . '/') === 0)) return ['', false]; // de sleutel gaat alleen naar Meta
  $b = ak_web($url, ['Authorization: Bearer ' . $s['wa']['t'], 'User-Agent: happyelectra'], null, 20, 4000000); return [$b[0] === 200 && strlen($b[1]) > 100 ? base64_encode($b[1]) : '', false];
}

/* ---------- lezen: een WhatsApp-bericht wordt een bericht zoals ak.php het kent ---------- */
function ak_wa_taal($t, $nr) { // eerst op de woorden, anders op het land van het nummer
  $w = ' ' . ak_woorden($t) . ' '; $D = ['nl' => 'ik hoe wat het een jullie kan mag voor waar hallo hoi geld verdienen niet', 'en' => 'i how what the you can is do for where hello hi money earn not please want', 'fr' => 'je comment que quoi le la les vous est pour où bonjour salut argent gagner pas combien', 'es' => 'yo cómo como qué que el los puedo para dónde hola dinero ganar cuánto quiero', 'sw' => 'mimi vipi nini jinsi gani habari hujambo pesa kupata naweza ninaweza wapi kwa ya ni kazi nataka mambo'];
  $b = ''; $h = 0; foreach ($D as $l => $x) { $n = 0; foreach (explode(' ', $x) as $q) if (strpos($w, ' ' . $q . ' ') !== false) $n++; if ($n > $h) { $h = $n; $b = $l; } elseif ($n === $h) $b = ''; }
  if ($b !== '') return [$b, $h]; $l = 'en';
  if (preg_match('/^(31|32|NL\.|BE\.)/', $nr)) $l = 'nl'; elseif (preg_match('/^(33|22[1-9]|FR\.|SN\.|GN\.|CI\.|ML\.|BF\.|TG\.|BJ\.)/', $nr) && !preg_match('/^22[07]/', $nr)) $l = 'fr'; elseif (preg_match('/^(34|ES\.)/', $nr)) $l = 'es'; elseif (preg_match('/^(255|TZ\.)/', $nr)) $l = 'sw';
  return [$l, 0];
}
function ak_wa_om($m, $c) { // geeft een update zoals Telegram, of null
  if (!is_array($m) || empty($m['id']) || !is_string($m['id']) || strlen($m['id']) > 300 || !empty($m['group_id'])) return null;
  $nr = isset($m['from']) && is_string($m['from']) && preg_match('/^\d{6,20}$/D', $m['from']) ? $m['from'] : ''; $bs = isset($m['from_user_id']) && is_string($m['from_user_id']) && preg_match('/^[A-Z]{2}\.[A-Za-z0-9.]{3,140}$/D', $m['from_user_id']) ? $m['from_user_id'] : '';
  if ($nr === '' && $bs === '') return null; if (isset($m['timestamp']) && time() - (int)$m['timestamp'] > 900) return null; // oude berichten na een storing laten we liggen
  $wa = ['id' => $m['id'], 'naar' => $nr !== '' ? $nr : $bs, 'bs' => $nr === '']; $wa['sleutel'] = 'wa:' . ($bs !== '' ? $bs : $nr); // de vaste code van Meta blijft gelijk, ook als het nummer later verborgen is
  $u = ['update_id' => $m['id'], 'wa' => $wa]; $b = ['chat' => ['id' => $wa['sleutel'], 'type' => 'private'], 'from' => []]; $t = isset($m['type']) ? $m['type'] : '';
  if ($t === 'interactive') { $i = isset($m['interactive']) && is_array($m['interactive']) ? $m['interactive'] : []; $d = isset($i['button_reply']['id']) ? $i['button_reply']['id'] : (isset($i['list_reply']['id']) ? $i['list_reply']['id'] : ''); if (!is_string($d) || $d === '') return null; $u['callback_query'] = ['data' => $d, 'message' => $b, 'from' => []]; return $u; }
  if (in_array($t, ['reaction', 'system', 'unsupported', ''], true)) return null; // hier hoort geen antwoord bij
  if ($t === 'text' && isset($m['text']['body']) && is_string($m['text']['body'])) $b['text'] = $m['text']['body'];
  elseif ($t === 'audio' && isset($m['audio']['id']) && is_string($m['audio']['id'])) $b['voice'] = ['file_id' => $m['audio']['id'], 'mime_type' => isset($m['audio']['mime_type']) && is_string($m['audio']['mime_type']) ? trim(explode(';', $m['audio']['mime_type'])[0]) : 'audio/ogg'];
  elseif (isset($m[$t]['caption']) && is_string($m[$t]['caption'])) { $b['photo'] = 1; $b['caption'] = $m[$t]['caption']; } else $b['photo'] = 1;
  $u['message'] = $b; return $u;
}
function ak_wa_lees($u, &$G, $nu) {
  $cb = isset($u['callback_query']) ? $u['callback_query']['data'] : ''; $chat = $u['wa']['sleutel']; $nieuw = ak_sessie($G, $chat, $nu); $wie = ak_wie($G, $chat); $S = &$G['s'][$wie];
  $t = isset($u['message']['text']) ? trim($u['message']['text']) : (isset($u['message']['caption']) ? trim($u['message']['caption']) : ''); $g = ak_wa_taal($t, $u['wa']['naar']);
  if (!isset($S['taal']) || ($cb === '' && $g[1] >= 2)) $S['taal'] = $g[0]; // John kiest niets vooraf: de taal volgt het bericht, en Andere taal wint tot het volgende duidelijke bericht
  $u['wa']['wie'] = $wie; $A = new AkGesprek($G, $S, $S['taal'], $chat, ''); $L = $S['taal']; $v = null;
  if ($cb === 'meer') { $v = $A->stuur(ak_wa_tekst('wat', $L), null, true); $f = $A->voet(); $v['m'] = [$A->inTaak() ? [$A->Z['andere'], 'taak'] : [$A->Z['hulp'], 'taak'], [$f['reken'], $f['rcb']], [$f['toon'], 'toon']]; if ($A->inTaak()) $v['m'][] = [$A->Z['klaar'], 'klaar']; $v['m'][] = [ak_wa_tekst('taal', $L), 'taal']; }
  elseif ($cb === 'john') { $v = $A->stuur(ak_wa_tekst('john', $L)); $v['naarjohn'] = true; }
  elseif ($cb === 'taal') { $v = $A->stuur(ak_wa_tekst('taal', $L), null, true); $v['m'] = [['Nederlands', 'l:nl'], ['English', 'l:en'], ['Français', 'l:fr'], ['Español', 'l:es'], ['Kiswahili', 'l:sw']]; $v['geenjohn'] = true; }
  elseif (preg_match('/^l:(nl|en|fr|es|sw)$/D', $cb, $q)) { $S['taal'] = $q[1]; $S['h'] = []; $A = new AkGesprek($G, $S, $q[1], $chat, ''); $v = $A->uit('hoi'); }
  if ($v === null) {
    if ($cb === '' && isset($u['message']['text'])) { $x = strtolower($t); $x = trim($x, " \t\n.!?"); // op WhatsApp typt niemand een schuine streep
      if (preg_match('/^start 1-[a-z0-9_-]{5,60}$/D', $x)) { $u['message']['text'] = '/' . $x; $nieuw = false; }
      elseif (preg_match('/^(hi|hello|hey|hallo|hoi|bonjour|salut|hola|habari|hujambo|mambo|start|menu|good (morning|afternoon|evening))$/D', $x)) { $u['message']['text'] = '/start'; $nieuw = false; }
      elseif (preg_match('/^(wis|stop|clear|delete|effacer|arr[eê]t|borrar|futa)$/uD', $x)) { $u['message']['text'] = '/wis'; $nieuw = false; }
      elseif (preg_match('/^(ama|kofi)$/D', $x)) $u['message']['text'] = '/' . $x;
      elseif (preg_match('/^(taak|taken|task|tasks|t[aâ]che|tarea|kazi)$/uD', $x)) $u['message']['text'] = '/taak';
      elseif (preg_match('/^(rekenhulp|calculator|calculer|calcular|hesabu)$/D', $x)) $u['message']['text'] = '/reken';
      elseif (preg_match('/^(oefenen|practise|practice|practicar|fanya mazoezi|s.{1,3}exercer)$/uD', $x)) $u['message']['text'] = '/oefen'; }
    $v = ak_lees($u, $G, $nu); }
  if (!$v) return null; $v['wa'] = $u['wa']; $v['cb'] = ''; if ($nieuw && $cb === '' && empty($v['spoed'])) { $D = ak_t(); $v['hoi'] = $D['T']['hoi'][$v['L']]; } // eerst zeggen wie wij zijn, dan pas het antwoord
  return $v;
}

/* ---------- aan- en uitzetten, vanaf het dashboard ---------- */
function ak_wa_proef($t, $p, $b, $a) { // kloppen de vier gegevens? geeft [fout, naam, nummer]
  if (!preg_match('/^[A-Za-z0-9]{50,600}$/D', $t)) return ['wasleutel', '', ''];
  if (!preg_match('/^\d{8,25}$/D', $p) || !preg_match('/^\d{8,25}$/D', $b) || $p === $b) return ['wanummer', '', ''];
  if (!preg_match('/^[0-9a-f]{32}$/D', $a)) return ['wageheim', '', ''];
  $q = ak_wa_vraag($t, $p . '?fields=display_phone_number,verified_name,name_status,code_verification_status,platform_type');
  if ($q[0] !== 200) return [ak_wa_fout_code($q, 'wanummer'), '', ''];
  if (empty($q[1]['display_phone_number'])) return ['wanummer', '', ''];
  if (isset($q[1]['name_status']) && strtoupper((string)$q[1]['name_status']) === 'DECLINED') return ['wanaamaf', '', ''];
  if (isset($q[1]['code_verification_status']) && in_array(strtoupper((string)$q[1]['code_verification_status']), ['NOT_VERIFIED', 'EXPIRED'], true)) return ['wanietklaar', '', ''];
  $z = ak_wa_vraag($t, $p . '?fields=id&appsecret_proof=' . hash_hmac('sha256', $t, $a));
  if ($z[0] !== 200) { $zf = ak_wa_fout_code($z, 'wageheim'); return [$zf === 'wasleutel' ? 'wageheim' : $zf, '', '']; } // hoort het geheim bij dezelfde app?
  $w = ak_wa_vraag($t, $b . '/phone_numbers?fields=id');
  if ($w[0] !== 200) return [ak_wa_fout_code($w, 'waandereapp'), '', ''];
  $in = false; foreach (isset($w[1]['data']) && is_array($w[1]['data']) ? $w[1]['data'] : [] as $x) if (isset($x['id']) && (string)$x['id'] === $p) $in = true;
  if (!$in) return ['wanummer', '', ''];
  return ['', ak_kort(isset($q[1]['verified_name']) ? (string)$q[1]['verified_name'] : '', 60), ak_kort((string)$q[1]['display_phone_number'], 25)];
}
function ak_wa_aan($s) { // geeft '' of een fout; Meta klopt hierbij meteen aan om te zien of dit adres van ons is
  $w = $s['wa']; $q = ak_wa_vraag($w['t'], $w['p'] . '?fields=platform_type,name_status,code_verification_status');
  if ($q[0] !== 200) return ak_wa_fout_code($q, 'waweg');
  if (isset($q[1]['name_status']) && strtoupper((string)$q[1]['name_status']) === 'DECLINED') return 'wanaamaf';
  if (isset($q[1]['code_verification_status']) && in_array(strtoupper((string)$q[1]['code_verification_status']), ['NOT_VERIFIED', 'EXPIRED'], true)) return 'wanietklaar';
  if (isset($q[1]['platform_type']) && $q[1]['platform_type'] !== 'CLOUD_API' && empty($w['pin'])) {
    $pin = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    $r = ak_wa_vraag($w['t'], $w['p'] . '/register', ['messaging_product' => 'whatsapp', 'pin' => $pin], 25);
    if ($r[0] !== 200) return ak_wa_fout_code($r, 'waaanmeld');
    ak_doe('he_ak', function (&$x) use ($pin) { $x['wa']['pin'] = $pin; return true; });
  }
  $q = ak_wa_vraag($w['t'], 'app?fields=id,is_live');
  if ($q[0] !== 200) return ak_wa_fout_code($q, 'wakoppel');
  if (isset($q[1]['is_live']) && $q[1]['is_live'] === false) return 'wanietlive';
  $app = isset($q[1]['id']) ? (string)$q[1]['id'] : ''; if (!preg_match('/^\d{5,25}$/D', $app)) return 'wakoppel';
  $r = ak_wa_vraag($app . '|' . $w['a'], $app . '/subscriptions', ['object' => 'whatsapp_business_account', 'callback_url' => 'https://happyelectra.africa/wash/ak_wa.php', 'fields' => 'messages', 'verify_token' => $w['v']], 30);
  if ($r[0] !== 200 || empty($r[1]['success'])) return ak_wa_fout_code($r, 'wakoppel');
  $r = ak_wa_vraag($w['t'], $w['b'] . '/subscribed_apps', new stdClass, 20);
  return $r[0] === 200 && !empty($r[1]['success']) ? '' : ak_wa_fout_code($r, 'wakoppel');
}

/* ---------- aflevering bijhouden voor proef na aanzetten (geen nummers, geen tekst) ---------- */
function ak_wa_status($st) {
  if (!is_array($st) || empty($st['status']) || !is_string($st['status'])) return;
  $s = strtolower($st['status']);
  if ($s === 'delivered' || $s === 'read') {
    ak_doe('he_ak', function (&$x) {
      if (!isset($x['wa']) || !is_array($x['wa'])) return false;
      if (!isset($x['wa']['proef']) || !is_array($x['wa']['proef'])) $x['wa']['proef'] = [];
      $x['wa']['proef']['afgeleverd'] = time();
      unset($x['wa']['proef']['mislukt']);
      return true;
    });
  } elseif ($s === 'failed') {
    $err = isset($st['errors'][0]) && is_array($st['errors'][0]) ? $st['errors'][0] : [];
    $fout = ak_wa_fout_code([400, ['error' => $err]], 'waweg');
    $wat = ak_wa_fout_tekst($fout);
    ak_doe('he_ak', function (&$x) use ($wat) {
      if (!isset($x['wa']) || !is_array($x['wa'])) return false;
      if (!isset($x['wa']['proef']) || !is_array($x['wa']['proef'])) $x['wa']['proef'] = [];
      $x['wa']['proef']['mislukt'] = [time(), $wat];
      $x['mis'] = [time(), $wat];
      return true;
    });
  }
}

/* ---------- hier klopt WhatsApp aan ---------- */
if (isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) {
  header('Cache-Control: no-store'); header('X-Content-Type-Options: nosniff'); header('X-Robots-Tag: noindex, nofollow'); $s = ak_stand();
  $nee = function () { header('Content-Type: application/json; charset=utf-8'); http_response_code(404); echo '{"ok":false}'; exit; };
  if ($_SERVER['REQUEST_METHOD'] === 'GET') { $q = function ($k) { return isset($_GET[$k]) && is_string($_GET[$k]) ? $_GET[$k] : ''; };
    if (empty($s['wa']['v']) || $q('hub_mode') !== 'subscribe' || !hash_equals($s['wa']['v'], $q('hub_verify_token')) || !preg_match('/^[A-Za-z0-9_-]{1,200}$/D', $q('hub_challenge'))) $nee();
    header('Content-Type: text/plain; charset=utf-8'); echo $q('hub_challenge'); exit; }
  if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !ak_wa_klaar($s)) $nee();
  $raw = (string)file_get_contents('php://input', false, null, 0, 1000001); $kop = isset($_SERVER['HTTP_X_HUB_SIGNATURE_256']) ? (string)$_SERVER['HTTP_X_HUB_SIGNATURE_256'] : '';
  if (strlen($raw) > 1000000 || !hash_equals('sha256=' . hash_hmac('sha256', $raw, $s['wa']['a']), $kop)) $nee();
  ignore_user_abort(true); @set_time_limit(150); header('Content-Type: application/json; charset=utf-8'); echo '{"ok":true}';
  if (function_exists('fastcgi_finish_request')) fastcgi_finish_request(); else { header('Content-Length: 11'); header('Connection: close'); while (ob_get_level()) ob_end_flush(); flush(); }
  if (empty($s['wa']['aan'])) exit; $j = json_decode($raw, true); $n = 0;
  foreach (is_array($j) && isset($j['entry']) && is_array($j['entry']) ? $j['entry'] : [] as $e) foreach (isset($e['changes']) && is_array($e['changes']) ? $e['changes'] : [] as $c) {
    $w = isset($c['value']) && is_array($c['value']) ? $c['value'] : []; if (!isset($c['field'], $w['metadata']['phone_number_id']) || $c['field'] !== 'messages' || (string)$w['metadata']['phone_number_id'] !== $s['wa']['p']) continue;
    foreach (isset($w['statuses']) && is_array($w['statuses']) ? $w['statuses'] : [] as $st) ak_wa_status($st);
    foreach (isset($w['messages']) && is_array($w['messages']) ? $w['messages'] : [] as $m) { if (++$n > 10) break 3; $u = ak_wa_om($m, $w); if ($u) { ak_doe('he_ak', function (&$x) { if (isset($x['wa'])) { if (!isset($x['wa']['proef']) || !is_array($x['wa']['proef'])) $x['wa']['proef'] = []; $x['wa']['proef']['in'] = time(); } return true; }); ak_werk($s, $u); } } }
}
