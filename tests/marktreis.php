<?php
require_once __DIR__.'/../wash/marktreis.php';
$r = ['ticket'=>'DC-T5a','code'=>'TST1','stad'=>'kitale','status'=>'nieuw',
      'onderdeel'=>'prijsmeting-lijst','einde'=>'2026-01-01T21:00:00.000Z','marktdag'=>'2026-01-02'];
$regels = [];
foreach ([[], [], ['ticket'=>'DC-T5d'], ['code'=>'TST2'], ['stad'=>'nairobi'],
    ['einde'=>'2026-01-01T20:59:59.999Z','marktdag'=>'2026-01-01'],
    ['stad'=>'kumasi','marktdag'=>'2026-01-01'], ['stad'=>'kumasi'],
    ['ticket'=>'DC-T7','code'=>'TST3'], ['status'=>'gestopt','code'=>'TST4']] as $verschil) {
    $regels[] = ['it'=>$verschil+$r];
}
$dagen = marktReizen($regels);
if (count($dagen)!==5 || $dagen!==marktReizen(array_reverse($regels))) {
    throw new Exception('Verkeerd aantal marktreizen of afhankelijk van verzendvolgorde');
}
