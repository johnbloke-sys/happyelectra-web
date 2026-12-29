<?php
// Test voor opdracht 74 (taakstappen in teller.php en losse uitvalpagina uitval.html).
// Draai met: php tests/teller_test.php (wordt ook meegenomen in tests/alles.py --snel).
if (PHP_SAPI !== 'cli') exit;

require_once __DIR__ . '/../wash/teller.php';

$passed = 0;
function eis($cond, $msg) {
  global $passed;
  if (!$cond) throw new RuntimeException("FOUT: $msg");
  $passed++;
}

// 1. Alle 5 geldige taakstappen worden herkend per taak en stad
foreach (['open', 'aanmeld', 'start', 'af', 'verstuurd'] as $stap) {
  $nm = he_naam('f', "$stap/DC-T0/kumasi");
  eis($nm !== '' && strpos($nm, 'DC-T0') !== false && strpos($nm, 'Kumasi') !== false, "Geldige stap $stap/DC-T0/kumasi");
}
eis(he_naam('f', 'aanmeld/aanmeld/nairobi') !== '', 'Aanmelding in Nairobi toegestaan');
eis(he_naam('f', 'verstuurd/DC-T2/onbekend') !== '', 'Onbekende stad toegestaan als onbekend');

// 2. Ongeldige stappen, onbekende taken, bezoekerscodes of kijktijd worden geweigerd
foreach ([
  'kijktijd/DC-T0/kumasi',
  'open/GEHEIM/kumasi',
  'open/DC-T0/amsterdam',
  'open/DC-T0/kumasi/bezoeker123',
  'open/DC-T0/kumasi?id=1'
] as $fout) {
  eis(he_naam('f', $fout) === '', "Ongeldige sleutel geweigerd: $fout");
}

// 3. uitval.html bestaat, laadt nul externe bestanden en bevat alle 5 talen
$uitval = (string)file_get_contents(__DIR__ . '/../uitval.html');
eis($uitval !== '', 'uitval.html bestaat');
eis(stripos($uitval, 'http://') === false && stripos($uitval, 'https://') === false, 'uitval.html laadt geen externe adressen');
eis(!preg_match('/<script[^>]+src=/i', $uitval) && !preg_match('/<link[^>]+href=/i', $uitval), 'uitval.html gebruikt geen externe scripts of stylesheets');
foreach (['nl:', 'en:', 'fr:', 'es:', 'sw:'] as $tl) {
  eis(strpos($uitval, $tl) !== false, "uitval.html bevat taal $tl");
}

echo "OK: $passed controles geslaagd (teller taakstappen + uitval.html).\n";
