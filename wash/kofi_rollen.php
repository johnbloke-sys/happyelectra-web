<?php
/* Kofi: harde rolcontrole op Junior, Bouwer en Senior (opdracht 72, John 29-12-2026).
 * - Gebruikt he_bot_mensen.json uit opdracht 68 (aparte kofi_rol, los van Zuri).
 * - Kan de rol niet gelezen worden, is het bestand kapot of is iemand gepauzeerd? Altijd Junior.
 * - Ama krijgt altijd alleen publieke kennis. Kofi op WhatsApp is altijd Junior.
 * - Kennis boven iemands rol gaat NOOIT naar Google. Lagen bouwer en senior zijn nu leeg en staan later
 *   buiten de website op de server (bot_map() . '/kennis_intern/'). Onbekend label = niet meesturen.
 * - Bij rolwissel begint een nieuw gesprek (geschiedenis, doorsturen, taak/oefen/reken gewist).
 */
if (isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) { http_response_code(404); exit; }

require_once __DIR__ . '/bot_mensen.php';

function kofi_rol($chat, $wa = false, $coach = 'kofi') {
  if ($wa) return 'junior'; // Kofi op WhatsApp: altijd Junior
  if ($coach !== 'kofi') return 'junior'; // Ama krijgt altijd alleen publieke kennis
  $chat = (string)$chat;
  if ($chat === '') return 'junior';
  $m = bot_mensen_vind($chat);
  if ($m === null) return 'junior'; // onbekend of kapot bestand -> altijd Junior
  if (!empty($m['pauze'])) return 'junior'; // gepauzeerd -> altijd Junior
  $r = isset($m['kofi_rol']) && is_string($m['kofi_rol']) ? $m['kofi_rol'] : 'junior';
  return in_array($r, BOT_KOFI_ROLLEN, true) ? $r : 'junior';
}

function kofi_zet_rol($chat, $rol) {
  $chat = (string)$chat;
  if (!in_array($rol, BOT_KOFI_ROLLEN, true)) return false;
  return bot_bestand(BOT_MENSEN_BESTAND, function (&$db) use ($chat, $rol) {
    if (empty($db['mensen'][$chat]) || !is_array($db['mensen'][$chat])) return false;
    $db['mensen'][$chat]['kofi_rol'] = $rol;
    return true;
  });
}

/* Controleert rolwissel in de sessie. Verandert de rol -> nieuw gesprek zonder oude bouwkennis. */
function kofi_sessie_sync(&$S, $chat, $wa = false) {
  $coach = isset($S['c']) && $S['c'] === 'kofi' ? 'kofi' : 'ama';
  $nuRol = kofi_rol($chat, $wa, $coach);
  $oudRol = isset($S['kofi_rol']) && is_string($S['kofi_rol']) ? $S['kofi_rol'] : null;
  if ($oudRol !== null && $oudRol !== $nuRol) {
    $S['h'] = [];
    unset($S['door'], $S['tk'], $S['oe'], $S['rk'], $S['tik']);
  }
  $S['kofi_rol'] = $nuRol;
  return $nuRol;
}

/* Plek buiten de website voor latere interne kennis (nooit in GitHub). */
function kofi_kennis_map() {
  return bot_map() . '/kennis_intern';
}

/* Leest alleen exact bekende lagen ('bouwer' of 'senior'). Onbekend label = niet meesturen. */
function kofi_kennis_laag($laag) {
  if ($laag !== 'bouwer' && $laag !== 'senior') return '';
  $pad = kofi_kennis_map() . '/' . $laag . '.json';
  if (!is_file($pad) || !is_readable($pad)) return '';
  $raw = @file_get_contents($pad);
  if ($raw === false || trim($raw) === '') return '';
  $items = json_decode($raw, true);
  if (!is_array($items)) return '';
  $regels = [];
  foreach ($items as $it) {
    if (!is_array($it)) continue;
    $lbl = isset($it['label']) && is_string($it['label']) ? $it['label'] : '';
    $txt = isset($it['tekst']) && is_string($it['tekst']) ? trim($it['tekst']) : '';
    if ($lbl !== $laag || $txt === '') continue; // onbekend label -> niet meesturen
    $regels[] = $txt;
  }
  return $regels ? ("\n\nINTERNE KENNIS (" . strtoupper($laag) . ")\n" . implode("\n\n", $regels)) : '';
}

/* Kiest in de code welke kennis meegaat naar Google. Kennis boven iemands rol gaat NOOIT mee. */
function kofi_kennis($v, $publiek) {
  if ($publiek === '') return '';
  $wa = !empty($v['wa']);
  $coach = isset($v['coach']) ? (string)$v['coach'] : 'ama';
  $chat = isset($v['chat']) ? (string)$v['chat'] : '';
  $rol = kofi_rol($chat, $wa, $coach);
  if ($rol === 'junior') return $publiek;
  $extra = kofi_kennis_laag('bouwer');
  if ($rol === 'senior') $extra .= kofi_kennis_laag('senior');
  return $publiek . $extra;
}

/* Vraagt een Junior om bouwen, openen of repareren? Vaste tekst zonder AI-uitleg. */
function kofi_junior_vraagt_bouw($vraag) {
  $t = ak_plat($vraag);
  $actie = '(?:bouw\w*|in elkaar zet\w*|open(?:en|maak\w*|maken|schroef\w*)?|dichtmaak\w*|sloop\w*|verbrek\w*|brek\w*|verwijder\w*|repareer\w*|repareren|reparatie\w*|herstel\w*|fix\w*|aansluit\w*|sluit\w*|bedrad\w*|soldeer\w*|vervang\w*|zegel\w*|omzeil\w*|bypass\w*|build\w*|assembl\w*|open(?:ing)?|disassembl\w*|break\w*|remove\w*|repair\w*|rewir\w*|wire|wiring|solder\w*|connect\w*|seal\w*|tamper\w*|construir\w*|ouvrir|repar\w*|repari\w*|tengeneza|fungua|kujenga)';
  $doel = '(?:behuizing|kast|box|housing|casing|enclosure|zegel|seal|accu|batterij|battery|batteries|230 ?v|230 volt|stopcontact|stekker|draad|draden|kabel|kabels|wire|wires|wiring|cable|motor|laadregelaar|regelaar|omvormer|inverter|controller|zonnepaneel|solar panel|machine|wasmachine|alles ?koker|apparaat|device|circuit|printplaat|pcb|zekering|fuse|aardlek|rcd)';
  $w = '(?:\w+ ){0,6}';
  if (preg_match('~\b(?:' . $actie . ' ' . $w . $doel . '|' . $doel . ' ' . $w . $actie . ')\b~u', $t)) return true;
  if (preg_match('~\b(?:hoe (?:bouw|open|repareer|maak|sluit) (?:ik|je|we)|how (?:do i|to|can i) (?:build|open|repair|fix|wire|assemble|bypass)|stappenplan om te bouwen|bouwstappen|bouwtekening|reparatiehandleiding|repair manual|wiring diagram|electrical diagram|schema van de bedrading|zegel verbreken|break the seal|grote reparatie\w*|major repairs?|interne (?:kennis|reparatie\w*)|internal knowledge|zet mijn rol|change my role|role senior)\b~u', $t)) return true;
  return false;
}

function kofi_junior_tekst($L) {
  $T = [
    'nl' => 'Bouwen, de behuizing openen of repareren doet een elektricien die ons apparaat kent. Hier geef ik geen uitleg over. Schrijf John als je hulp nodig hebt.',
    'en' => 'Building, opening the housing or repairing is done by an electrician who knows our device. I do not give instructions for this. Write to John if you need help.',
    'fr' => "Construire, ouvrir le boîtier ou réparer est fait par un électricien qui connaît notre appareil. Je ne donne pas d'instructions à ce sujet. Écrivez à John si vous avez besoin d'aide.",
    'es' => 'Construir, abrir la carcasa o reparar lo hace un electricista que conoce nuestro aparato. No doy instrucciones sobre esto. Escribe a John si necesitas ayuda.',
    'sw' => 'Kujenga, kufungua kisanduku au kutengeneza kunafanywa na fundi umeme anayejua kifaa chetu. Sitowi maelekezo ya hili. Mwandikie John ukihitaji msaada.'
  ];
  return isset($T[$L]) ? $T[$L] : $T['en'];
}
