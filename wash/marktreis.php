<?php
require_once __DIR__.'/bot_kern.php';
// De wachtrij kan dezelfde meting opnieuw aanbieden. Groepeer ook verschillende
// metingen van één bezoek, onafhankelijk van ontvangsttijd en verzendvolgorde.
function marktReizen(array $antwoorden): array {
    $steden = bot_steden()['steden'];
    $dagen = [];
    foreach ($antwoorden as $antwoord) {
        $r = $antwoord['it'];
        $stad = $r['stad'] ?? null;
        $code = $r['code'] ?? null;
        $tijd = $r['einde'] ?? null;
        if (!is_string($stad) || !isset($steden[$stad]) ||
            !is_string($code) || !preg_match('/^[A-Z0-9]{4,8}$/D', $code) ||
            !is_string($tijd) || !preg_match('/^\d{4}-\d\d-\d\dT\d\d:\d\d:\d\d\.\d{3}Z$/D', $tijd) ||
            ($r['onderdeel'] ?? '') !== 'prijsmeting-lijst' || ($r['status'] ?? '') !== 'nieuw' ||
            !in_array($r['ticket'] ?? '', ['DC-T5a','DC-T5b','DC-T5c','DC-T5d'], true)) continue;
        $datum = DateTimeImmutable::createFromFormat('Y-m-d\TH:i:s.v\Z', $tijd, new DateTimeZone('UTC'));
        if (!$datum) continue;
        $dag = $datum->setTimezone(new DateTimeZone($steden[$stad]['tz']))->format('Y-m-d');
        if (($r['marktdag'] ?? '') !== $dag) continue;
        $sleutel = "$dag|$stad|$code";
        $dagen[$sleutel] = ['dag'=>$dag, 'stad'=>$stad, 'code'=>$code,
            'munt'=>$steden[$stad]['munt'], 'bedrag'=>bot_marktreis($steden[$stad])];
    }
    krsort($dagen);
    return array_values($dagen);
}
