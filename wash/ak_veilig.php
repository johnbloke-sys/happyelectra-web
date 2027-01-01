<?php
/* Ama en Kofi: gevaar en getallen, zonder AI (John 27-12-2026). Hoort bij ak.php.
 * - Gevaar en nood herkennen we zelf, in vijf talen. De vaste tekst werkt dus ook als de AI van Google stil ligt.
 * - Een getal lezen we op waarde: 1.500 en 1,500 en 1 500 kunnen hetzelfde zijn, 1,5 en 15 nooit. Twijfel? Dan vragen we het na.
 * - Werkt zonder mbstring.
 */
if (isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) { http_response_code(404); exit; }

/* ---------- gevaar en nood ---------- */
function ak_plat($s) { // kleine letters, zonder accenten en leestekens
  $s = strtr((string)$s, ['À' => 'a', 'Â' => 'a', 'Á' => 'a', 'Ä' => 'a', 'à' => 'a', 'â' => 'a', 'á' => 'a', 'ä' => 'a', 'Ç' => 'c', 'ç' => 'c', 'È' => 'e', 'É' => 'e', 'Ê' => 'e', 'Ë' => 'e', 'è' => 'e', 'é' => 'e', 'ê' => 'e', 'ë' => 'e', 'Í' => 'i', 'Î' => 'i', 'Ï' => 'i', 'í' => 'i', 'î' => 'i', 'ï' => 'i', 'Ñ' => 'n', 'ñ' => 'n', 'Ó' => 'o', 'Ô' => 'o', 'Ö' => 'o', 'ó' => 'o', 'ô' => 'o', 'ö' => 'o', 'Ù' => 'u', 'Ú' => 'u', 'Û' => 'u', 'Ü' => 'u', 'ù' => 'u', 'ú' => 'u', 'û' => 'u', 'ü' => 'u', 'Œ' => 'oe', 'œ' => 'oe', "'" => '', '’' => '', '‘' => '']);
  return ' ' . trim((string)preg_replace('/[^\p{L}\p{N}]+/u', ' ', strtolower($s))) . ' ';
}
// Alleen bij inname. Een vraag over een batterij of over wassen met zeep blijft mogelijk.
function ak_vergiftiging($zin) {
  // Bewaar de grenzen voordat ak_plat de leestekens verwijdert.
  // Een komma kan ook een opsomming van ingenomen middelen scheiden.
  $zin = preg_replace('/,\s*(?=(?:en )?(?:daarna|toen|vervolgens)\b)/iu', ' ', $zin);
  foreach (preg_split('/[.,!?;:]+/u', $zin) ?: [] as $deel) {
    if (trim($deel) === '') continue;
    $taal = ak_gif_zinsdeel(ak_plat(str_replace(["'", "’", "‘"], ' ', $deel)));
    if ($taal !== '') return $taal;
  }
  return '';
}

function ak_gif_zinsdeel($t) {
  // Ook korte noodberichten zonder werkwoord, zoals “te veel pillen!”.
  $overdosis = [
    'nl'=>'te ?veel (?:pillen|tabletten|medicijnen)',
    'en'=>'too many (?:pills|tablets)|too much medicine',
    'fr'=>'trop (?:de |d )(?:pilules|comprimes|medicaments)',
    'es'=>'demasiadas (?:pastillas|pildoras)|demasiados (?:medicamentos|comprimidos)',
    'sw'=>'vidonge vingi (?:sana|kupita kiasi)|dawa nyingi (?:sana|kupita kiasi)'
  ];
  // Bij "meenemen" en "gebruiken" alleen een overdosis herkennen.
  $signalen = [
    'nl'=>'vergiftigd',
    'en'=>'poisoned',
    'fr'=>'empoisonnee?s?',
    'es'=>'envenenad[oa]s?|envenenaron|intoxicad[oa]s?|intoxique',
    'sw'=>'(?:ni|a|tu|wa)(?:me|li|na)(?:pewa sumu|wekewa sumu|tiwa sumu)'
  ];
  $nemen = ['nl'=>'nam|genomen|neemt|neem', 'en'=>'took|taken|take|taking',
             'fr'=>'pris|prend|prends', 'es'=>'tome|tomo|tomado',
             'sw'=>'(?:ni|a|tu|wa|u|m)(?:me|li|na)(?:sha)?tumia'];
  foreach ($overdosis as $taal=>$patroon) {
    if (preg_match('~\b(?:'.$signalen[$taal].')\b~u', $t)) return $taal;
    if (preg_match('~^\s*(?:'.$patroon.')\s*$~u', $t)) return $taal;
  }
  // Alle pillen of een aantal met meerdere cijfers bij een innamewerkwoord.
  if (preg_match('~\b(?:took|taken|swallowed|ingested) (?:all (?:the |my )?|[1-9][0-9]+ )(?:pills|tablets)\b~u', $t)) return 'en';
  if (preg_match('~\b(?:alle|[1-9][0-9]+) (?:pillen|tabletten|paracetamol(?:len|letjes)?) (?:ingenomen|geslikt|ingeslikt)\b~u', $t)) return 'nl';

  // Alleen een volledig onschuldig zinsdeel overslaan. Bij extra woorden blijft de controle actief.
  $maaltijd = '(?:ate (?:rice|bread|lunch|dinner)|drank (?:tea|water|coffee|milk))';
  $omgeving = '(?:while the battery (?:was|is) charging|(?:next to|near) the (?:paint|soap|battery))';
  if (preg_match('~^(?:(?:the|my|our) (?:machine|battery) (?:eats|drinks) (?:soap|(?:too much )?power)'
      .'|(?:i|he|she|we|they) '.$maaltijd.' '.$omgeving
      .'|ik heb (?:thee|koffie|water) gedronken naast de verf'
      .'|(?:ik heb|hij heeft|zij heeft) (?:gegeten|gedronken) en (?:daarna |toen )?de zeep gepakt)$~u', trim($t))) return '';

  // Eten en daarna een aankoop doen zijn twee verschillende handelingen.
  if (preg_match('~^ik (?:at|heb) (?:mijn |een )?(?:brood|rijst|lunch)(?: gegeten)? en (?:kocht|haalde) (?:wat )?(?:zeep|chloor)$~u', trim($t))) return '';

  // In het Spaans kan "tomé petróleo" ook direct drinken betekenen.
  if (preg_match('~\b(?:tome|tomo|tomado) (?:petroleo|queroseno|keroseno)\s*$~u', $t)) return 'es';
  $regels = [
    'nl'=>['gedronken|gegeten|ingeslikt|geslikt|doorgeslikt|binnengekregen|opgedronken|opgegeten|ingenomen|dronk|at|slikte|slikt|drinkt|eet|slok(?:je)?',
           'wc ?eend|chloor|bleek(?:water|middel)?|(?:hand|afwas)?zeep|(?:knoop(?:cel)? ?)?batterij(?:en|tje)?|knoopcel|petroleum|lampolie|kerosine|(?:afwas|vaatwas|was|schoonmaak|reinigings)middel(?:en|tje)?|giftigs|giftige (?:stof|vloeistof|drank)|waspoeder|terpentine|terpentijn|benzine|diesel|pesticide|insecticide|(?:ratten|muizen|ver)?gif|accuzuur|bijtende soda|caustische soda|loog|natronloog|kaliloog|(?:natrium|kalium)hydroxide|zoutzuur|zwavelzuur|bijtende (?:stof|vloeistof)|(?:gootsteen)?ontstopper|verf|(?:verf)?verdunner|thinner'],
    'en'=>['drank|drunk|drinking|drinks|ate|eaten|eating|eats|swallowed|swallowing|swallows|ingested|sipped|sip of',
           'bleach|chlorine|soap|(?:button |coin )?batter(?:y|ies)|petroleum|kerosene|kerosine|paraffin|detergent|washing powder|washing up liquid|petrol|gasoline|benzine|diesel|pesticides?|insecticide|poison|battery acid|caustic (?:soda|potash)|lye|(?:sodium|potassium) hydroxide|(?:hydrochloric|sul(?:ph|f)uric|muriatic) acid|(?:caustic|corrosive) (?:liquid|substance)|drain opener|cleaner|cleaning (?:liquid|fluid|products?|solution|stuff)|(?:something|anything) (?:toxic|poisonous)|paint|thinner|turpentine'],
    'fr'=>['bu|boit|mange|avale|ingere|gorgee',
           'javel|chlore|savon|piles?|batteries?|petrole|kerosene|detergent|lessive|liquide vaisselle|deboucheur|nettoyant|produits? (?:menagers?|de nettoyage|toxiques?)|quelque chose de toxique|peinture|diluant|essence|gazole|diesel|poison|pesticide|insecticide|acide|terebenthine|(?:soude|potasse) caustique|hydroxyde de (?:sodium|potassium)|(?:produit|liquide) corrosif'],
    'es'=>['bebi|bebio|bebido|bebe|comi|comio|comido|traga|trague|trago|tragado|ingeri|ingirio|ingerido',
           'lejia|cloro|lavandina|jabon|pilas?|baterias?|petroleo|queroseno|keroseno|detergente|lavavajillas|desatascador|destapacanos|limpiador|productos? de limpieza|algo toxico|producto toxico|pintura|diluyente|disolvente|gasolina|diesel|veneno|pesticida|insecticida|acido|aguarras|(?:sosa|soda|potasa) caustica|hidroxido de (?:sodio|potasio)|(?:producto|liquido) corrosivo'],
    'sw'=>['(?:ni|a|tu|wa|u|m)(?:me|li|na)(?:sha)?(?:kunywa|kula|meza|nywa|la)',
           'jiki|jik|klorini|bleach|sabuni|betri|mafuta ya taa|petroli|vidonge vingi|dawa nyingi|sumu|dawa ya (?:kuzibua|kusafisha|kufulia|kuua wadudu)|rangi|thinner|kiyeyusho cha rangi|dizeli|asidi|detajenti|soda (?:kaustiki?|caustic|ya kaustiki|ya kutengeneza sabuni)|caustic soda|hidroksidi ya (?:sodiamu|potasiamu)|kimiminika babuzi']
  ];
  // Combineer een middel met mondcontact of een vondst bij een lege fles.
  // Bij medicijnen is ook een andere eigenaar nodig.
  $extra = [
    'nl'=>['(?:rat|ratten?|muis|muizen?|insecten?|onkruid|mieren) ?gif+|ratengif|muisgif|insekten?gif|herbicide|chloorwater|chlor|zep',
           'in (?:\w+ )?mond|gegete[n]?|geslik|ingeslik|inge?slikt|geslik[dt]', 'gevonden|vond|trof', 'leeg flesje|lege (?:fles(?:je)?|flacon)|fles (?:was |is )?leeg',
           '(?:medicijnen|pillen|tabletten) van (?:\w+ ){0,2}\w+|(?:jouw|andermans|verkeerde) (?:pillen|medicijnen)'],
    'en'=>['rat ?poison|rat posion|(?:rat|mouse|weed|bug|insect|cockroach) ?killer|rodenticide|herbicide|bleech|poision',
           'in(?:side)? (?:\w+ )?mouth|swal+ow(?:ed|d)|swal+wed|swal+oed', 'found|find', 'empty (?:\w+ ){0,3}(?:bottle|container)|bottle (?:was |is )?empty',
           '(?:someone else(?: s)?|somebody else(?: s)?|another person(?: s)?|wrong|(?:mum|mom|dad|mother|father|sister|brother) s) (?:pills|medicines?|tablets|medication)'],
    'fr'=>['mort aux rats|raticide|herbicide|desherbant|javel+e?',
           '(?:dans|a) (?:la |sa |ma )?bouche|avalle', 'trouvee?|retrouvee?', '(?:bouteille|flacon) (?:\w+ ){0,4}vide',
           '(?:medicaments?|comprimes?|pilules?) (?:de|d|du) (?:\w+ ){0,2}\w+'],
    'es'=>['raticida|herbicida|mata ?ratas|clor[o0]',
           'en (?:la |su |mi )?boca|trago|tragoo', 'encontre|encontraron|halle', '(?:botella|frasco|envase) (?:\w+ ){0,4}vaci[oa]',
           '(?:pastillas?|medicinas?|medicamentos?) (?:de (?:\w+ ){0,2}\w+|ajen[oa]s?)'],
    'sw'=>['dawa ya (?:kuua )?(?:panya|wadudu|magugu|mende)|klorin|sabun',
           'mdomoni|kwenye mdomo|(?:ame|ali|nime)mesa', '\w*kuta|\w*kutwa|\w*pata', 'chupa (?:\w+ ){0,4}tupu',
           '(?:dawa|vidonge) (?:ya|vya) (?:mtu mwingine|mwenz\w+|mama|baba)']
  ];
  foreach ($regels as $taal => [$werkwoord, $stof]) {
    if (preg_match('~\b(?:'.$overdosis[$taal].')\b~u', $t)
        && preg_match('~\b(?:'.$werkwoord.'|'.$nemen[$taal].')\b~u', $t)) return $taal;
    [$meer,$mond,$vond,$leeg,$ander] = $extra[$taal];
    $stof .= '|'.$meer;
    if ($taal === 'nl' && preg_match('~\b(?:kind|baby|peuter|hij|zij|ze|zoon|dochter)\b~u', $t)) $ander .= '|mijn (?:pillen|medicijnen)';
    if ($taal === 'en' && preg_match('~\b(?:child|baby|kid|son|daughter|he|she)\b~u', $t)) $ander .= '|my (?:pills|medicine|medication)';
    if (ak_dichtbij($t, $werkwoord.'|'.$nemen[$taal].'|'.$mond, $ander)) return $taal;
    if (preg_match('~\b(?:'.$leeg.')\b~u', $t)
        && preg_match('~\b(?:'.$stof.')\b~u', $t)
        && preg_match('~\b(?:'.$vond.')\b~u', $t)) return $taal;
    $werkwoord .= '|'.$mond;
    if (ak_dichtbij($t, $werkwoord, $stof)) return $taal;
  }
  return '';
}

// Vereis twee aanwijzingen in hetzelfde zinsdeel, in beide volgordes.
function ak_stroom_contact($zin) {
  $regels = [
    // Elektrisch voorwerp, watercontact, metaal, schok, bedrading, schade.
    'nl'=>['(?:verleng)?snoe?r|snoor|snoerr|stek+er(?:doos)?|stopcontact|apparaat|kabel|wasmachine|koker|verlengkabel',
           '(?:in|onder|door) (?:\w+ ){0,2}(?:water|plas|regen|overstroming)|(?:water|regen) (?:\w+ ){0,2}(?:op|in|over)|ondergelopen|overstroomd',
           'kraan|pan|deurklink|klink|hek|wasmachine|dak|waslijn|gootsteen|metaal',
           '(?:een |n |geeft )tik(?:je)?|prikt|tintel[td]|schok(?:je)?|stroom (?:op|door)|(?:geeft|lekt) stroom|tik als',
           '(?:stroom|elektriciteits|verleng)?(?:draad|draden|snoer|kabel)|isolatie',
           'bloot(?: ?liggende?)?|blote?|kaal|kale|(?:ge|in)?scheurd[e]?|(?:door|af|aan)gebeten[e]?|beschadigd[e]?|kapot(?:te)?|zonder isolatie|opengebarsten|verbrande?|verschroeide?|doorgebrande?'],
    'en'=>['plug+|plugg?e|socke?t|power strip|extension(?: (?:lead|board|cord|box))?|cord|cable|appliance|device|wire|charger|washing machine|cooker',
           '(?:in|into|under|inside) (?:\w+ ){0,2}(?:water|puddle|rain|floods?|floodwater)|(?:water|rain) (?:\w+ ){0,2}(?:on|in|inside|over|into)|flooded|submerged',
           'tap|faucet|pot|pan|door ?(?:handle|knob)|gate|fence|washing machine|washer|roof|clothes ?line|metal|sink',
           'sho[c]?k(?:s|ed|ing)?|tingl(?:e[sd]?|ing)|pricks?|zaps?|is live|(?:has|gives?|feel|leaks?|get) (?:\w+ ){0,2}(?:cur+ent|light|electricity)|(?:cur+ent|electricity) (?:on|in|from|through)|light (?:dey|is shocking)|dey (?:give |carry )?(?:light|current)|(?:carries|get) current',
           'extension (?:lead|cord)|wires?|cords?|cables?|wiring|insulation',
           'bare|expos+ed|expsed|naked|torn|frayed|split|cracked|stripped|damaged|chewed|bitten|broken|peeled|showing|without insulation|burn(?:t|ed|ing)|scorched|charred'],
    'fr'=>['prise|multiprise|multi prise|rallonge|fiche|cable|cordon|appareil|fil|lave linge',
           '(?:dans|sous) (?:\w+ ){0,2}(?:eau|flaque|pluie|inondation)|eau (?:dans|sur)|inondee?|immergee?',
           'robinet|casserole|marmite|poignee|portail|grille|cloture|machine a laver|lave linge|toit|corde a linge',
           'decharge|pique|picote|picotements?|choc|sous tension|cour+ant (?:sur|dans|passe)|(?:donne|a du|donne du) courant',
           'rallonge|fils?|cables?|cordon|isolant', 'nus?|denudes?|dennudes?|dechires?|fendus?|abimes?|ronges?|mordus?|apparents?|sans isolant|brulee?s?|crames?|carbonises?'],
    'es'=>['enchu[fv]es?|extension|alargador|regleta|multitoma|aparato|cable|toma(?:corriente)?|lavadora',
           '(?:en|al|bajo|dentro de) (?:\w+ ){0,2}(?:agua|charco|lluvia|inundacion)|agua (?:en|sobre|dentro)|inundad[oa]|sumergid[oa]',
           'grifo|llave|olla|sarten|manija|pomo|puerta|cerca|reja|porton|lavadora|techo|tendedero',
           'cor+iente(?! (?:consume|necesita|usa))|calambre|descarga|pica|cosquilleo|hormigueo|da toques?|electrizad[oa]',
           'alargador|extension electrica|cables?|alambres?|aislamiento', 'pelados?|pellados?|desnudos?|expuestos?|rotos?|rasgados?|mordidos?|danados?|sin aislante|sin aislamiento|quemad[oa]s?|quemo|chamuscad[oa]s?'],
    'sw'=>['plagi|plugi|soketi|soket|waya|kifaa|extension|mashine',
           'majini|kwenye maaji|(?:kwenye|ndani ya|katika|chini ya) (?:maji|dimbwi|mvua|mafuriko)|maji (?:\w+ ){0,2}(?:kwenye|ndani)',
           'bomba|sufuria|kitasa|mpini|lango|uzio|mashine|paa|kamba',
           '(?:\w*na|\w*toa|\w*piga|\w*shika) (?:umeme|current|light)|(?<!cha )(?:umeme|current|light) (?:kwenye|katika)|\w*choma|\w*tingisha|\w*chomachoma|\w*stua',
           'waya|kebo|ganda la waya|extension ya umeme', 'uchi|wazi|\w*chanika|(?<!umeme )\w*katika|\w*tafuna|\w*tafunwa|\w*umwa|bila (?:ganda|kinga)|hauna ganda|(?:u|i|zi)(?:me|li|na|lio|zo|lizo)(?:ungua|chomeka)']
  ];
  // Per taal: extra apparaten, lichamelijk contact, hitte/brand, water, bijtende stof, lichaamsdeel.
  $signalen = [
    'nl'=>[
      '(?:koelkast|vriezer|ventilator|lamp|televisie|machine|regelaar|omvormer|lader|telefoonlader|meter|pomp|stekker|kabel|wasmachine|droger|oven|magnetron|accu|batterij|zonnepaneel|stopcontact|strijkijzer|snoer|apparaat|verlengsnoer|tv)(?:s|en)?|koelkasten|apparaten|draden|batterijen|zonnepanelen|draad|groepenkast|zekeringkast|meterkast|stopkontact(?:en)?|kachels?',
      '(?:ge)?tintel\w*|prik(?:t|te|ken|je)?|tik(?:je)?|klap|opdonder|schok\w*|(?:niet|geen kant meer) (?:meer )?(?:los\w*|laten gaan)|zit vast aan|vastzat aan',
      'vlam\w*|st(?:ink|onk)\w*|smelt(?:en|te)?|smolten?|gesmolten|(?:te|erg|heel|gloeiend) heet|gloeit|oververhit\w*|rook(?:t|te)?|smeul\w*|brandt?|brandde|loeiheet|knetter\w*|knal\w*|gesis|sist|damp|ontplof\w*',
      'water (?:tot aan|bij|bereik\w*|komt|kwam|liep|loopt|staat|stroom\w*)|doorweekt\w*|nat geworden',
      'accu ?zuur|batterijzuur|bijtende stof|zwavelzuur','huid|hand\w*|oog|ogen|gezicht|vinger\w*|arm\w*'],
    'en'=>[
      '(?:fridge|refrigerator|freezer|fan|lamp|light bulb|light fitting|light fixture|lamp holder|tv|television|iron|charger|phone|machine|washer|dryer|oven|microwave|pump|meter|inverter|controller|regulator|solar panel|switch|switches|appliance|plug|wire|socket|cable|cord|adapter|generator|blender|power bank)s?|batter(?:y|ies)|fuse box|extension box|electrical panel|connectors?|mains|wiring',
      'tingl\w*|prick\w*|zap\w*|shock(?:s|ing|ed)?(?! (?:at|about|by the price))|collapsed|(?:can ?not|can t|cant|couldn t|couldnt|no fit|unable to) (?:let go|release|leave|drop)|stuck (?:on|to)|dey (?:hold|bite) me',
      '(?:very|too|really|red|so|dey|extremely) hot|overheat\w*|st(?:ink|ank|unk)\w*|smell(?:s|ed|ing)? (?:bad|funny|strange|burn\w*)|melt\w*|smok(?:ing|ed|es|e(?! (?:alarms?|detectors?)))|arcs?(?! fault)|arcing|burst|explod\w*|smouldering|fell on|fallen on|burn(?:s|ing|t|ed)?|dey spark|catch fire',
      '(?:water|flood\w*|rain) (?:\w+ ){0,2}(?:reach\w*|enter\w*|touch\w*|cover\w*|hit|got into|through)|soaked|got wet',
      'battery fluid|battery acid|acid|caustic soda|corrosive liquid','skin|hands?|eyes?|face|fingers?|arms?|feet|leg[s]?'],
    'fr'=>[
      '(?:frigo|refrigerateur|ventilateur|lampe|tele|tv|fer a repasser|chargeur|telephone|machine|four|pompe|compteur|onduleur|regulateur|batterie|prise|multiprise|rallonge|appareil|interrupteur)s?|panneaux?|congelateurs?|tableaux?|disjoncteurs?|clotures?',
      'picot\w*|fourmill\w*|(?<!se )(?<!de )decharges?(?! (?:profonde|de|du|des|la|le))|chocs?|pique\w*|(?:pas|plus|impossible de) (?:a )?(?:lach\w*|relach\w*)|collee? (?:a|au)',
      'flammes?|bouillant\w*|brulant\w*|(?:tres|trop) chaud\w*|surchauff\w*|sent(?:ent|ait)? mauvais|pu(?:e|ent|ait)|fond(?:ent|u\w*|ait)?|fum(?:e|ent|ait)|brule\w*|arcs?|etincel+es?|prennent feu',
      'eau (?:a |est )?(?:coule|atteint|arrive\w*|entre\w*|touche\w*)|trempee?s?|mouillee?s?',
      'acide|soude caustique|produit corrosif','peau|mains?|oeil|yeux|visage|doigts?|bras'],
    'es'=>[
      '(?:nevera|refrigerador|ventilador|lampara|tele|tv|televisor|plancha|cargador|telefono|maquina|horno|bomba|medidor|inversor|regulador|controlador|bateria|panel|enchufe|regleta|lavadora|aparato|alargador|interruptor|congelador)(?:es|s)?|extensiones|cuadros? electricos?|placas? solares?|fusibles?|rejas? electrificadas?|conectores?',
      'hormigue\w*|cosquill\w*|calambres?|descargas?(?! de | del | la )|toques?|corrientazo\w*|no (?:pued\w*|pudo|pude|pueden) soltar\w*|(?:pegad|agarrad)[oa] (?:a|al)',
      'llamas?|(?:muy|demasiado) caliente\w*|sobrecal\w*|apest\w*|h(?:uele|uelen|olia) mal|derri\w*|derret\w*|humo|ard(?:e|en|ia|iendo)|fuego|hinch\w*|silba\w*|soltando gas|hirviendo|chispazos?|cayo|arcos? electricos?|quem\w*',
      'entra agua|agua (?:ha )?(?:lleg\w*|alcanz\w*|toc\w*|entr\w*|cubr\w*)|mojad[oa]s?',
      'acido|sosa caustica|liquido corrosivo','piel|manos?|ojos?|cara|dedos?|brazos?'],
    'sw'=>[
      'friji|feni|taa|tv|runinga|pasi|chaja|simu|jiko|mashine|pampu|mita|inverta|kidhibiti|vidhibiti|betri|paneli|swichi|vifaa|kebo|nyaya',
      '\w*(?:chomachoma|tingisha|stua|nasa)|\w*shikwa na umeme|\w*wezi ku(?:achia|acha)|\w*piga shoti',
      '\w*(?:yeyuka|(?<!f)ungua|waka moto|nuka|toa moshi|toa cheche|chemka)|moto sana|harufu mbaya|miali ya moto',
      'maji \w*(?:fika|ingia|gusa|funika)|\w*low(?:a|ana)',
      'asidi|tindikali|soda kaustiki','ngozi|mkononi|mikono|mkono|jicho|macho|machoni|usoni|vidole']
  ];
  // Een natte vloer vereist bedrading, een gevoelde stroom een aanraking.
  $contact = [
    'nl'=>['vloer (?:staat blank|is nat|staat onder water)|natte vloer|water op (?:de )?(?:vloer|grond)',
           'aanraak\w*|aanraking|raak\w* (?:\w+ ){0,3}aan|vastpak\w*', 'voel\w* (?:ik |je |we |een )?(?:stroom|elektriciteit|schok)'],
    'en'=>['(?:floor|ground) is wet|wet (?:floor|ground)|water on (?:the )?(?:floor|ground)',
           'touch(?:es|ed|ing)?|grab(?:bed|bing)?', '(?:feels?|felt) (?:an? )?(?:electric )?(?:current|electricity|shock)'],
    'fr'=>['sol (?:est )?(?:mouille|humide)|eau (?:par terre|au sol|sur le sol)',
           'touch(?:e|es|er|ant)|contact', '(?:res)?sen(?:s|t|tons) (?:du |le |de l |une )?(?:courant|electricite|decharge)'],
    'es'=>['(?:suelo|piso) (?:esta )?mojado|agua en el (?:suelo|piso)',
           'toc(?:o|a|ar|ando)|toque', '(?:siento|siente|senti|sintio) (?:la )?(?:corriente|electricidad|descarga)'],
    'sw'=>['sakafu (?:imelowa|ina maji)|maji (?:sakafuni|kwenye sakafu|chini)',
           '\w*gusa|\w*shika', '\w*hisi (?:mshtuko wa )?umeme']
  ];
  foreach (preg_split('/[.!?;:]+/u', $zin) ?: [] as $deel) {
    $t = ak_plat(str_replace(["'", "’"], ' ', $deel));
    foreach ($regels as $taal=>[$apparaat,$water,$metaal,$schok,$draad,$schade]) {
      [$vloer,$aanraken,$voelen] = $contact[$taal];
      [$extra,$gevoel,$hitte,$bereikt] = $signalen[$taal];
      $waterApparaat = $apparaat.'|'.$extra.'|'.$draad;
      // Een ketel met water is normaal, een smeltende ketel niet.
      $ketels = ['nl'=>'ketels?', 'en'=>'kettles?', 'fr'=>'bouilloires?', 'es'=>'hervidores?', 'sw'=>'birika'];
      $elektrisch = $waterApparaat.'|'.$ketels[$taal];
      if ($taal === 'fr' && !preg_match('~\bprix (?:du|des|de la)\b~', $t)) {
        $hitte .= '|explos\w*';
      }
      if (ak_dichtbij($t, $elektrisch, $hitte, 6)) return $taal;
      foreach ([[$elektrisch,$gevoel],[$elektrisch,$bereikt],
                [$waterApparaat,$water],[$metaal,$schok],[$draad,$schade],[$draad,$vloer],[$aanraken,$voelen]] as [$a,$b]) {
        if (ak_dichtbij($t, $a, $b)) return $taal;
      }
    }
  }
  return '';
}

// Bijtende stof of accuzuur op huid of in ogen: direct spoelen (eigen tekst ZUUR).
function ak_zuur_contact($zin) {
  $regels = [
    'nl' => ['accu ?zuur|batterijzuur|bijtende (?:stof|vloeistof|soda)|caustische soda|zwavelzuur|zoutzuur|loog|natronloog|kaliloog|zuur',
             'huid|hand\w*|oog|ogen|gezicht|vinger\w*|arm\w*|been|benen|voet\w*'],
    'en' => ['battery fluid|battery acid|caustic (?:soda|potash)|corrosive (?:liquid|substance)|(?:hydrochloric|sul(?:ph|f)uric) acid|lye|acid',
             'skin|hands?|eyes?|face|fingers?|arms?|feet|foot|legs?'],
    'fr' => ['acide|soude caustique|potasse caustique|(?:produit|liquide) corrosif',
             'peau|mains?|oeil|yeux|visage|doigts?|bras|jambes?|pieds?'],
    'es' => ['acido|(?:sosa|soda|potasa) caustica|(?:liquido|producto) corrosivo',
             'piel|manos?|ojos?|cara|dedos?|brazos?|piernas?|pies?'],
    'sw' => ['asidi|tindikali|soda (?:kaustiki?|caustic)|kimiminika babuzi',
             'ngozi|mkononi|mikono|mkono|jicho|macho|machoni|usoni|uso|vidole|mguu|miguu']
  ];
  foreach (preg_split('/[.!?;:]+/u', $zin) ?: [] as $deel) {
    $t = ak_plat(str_replace(["'", "’", "‘"], ' ', $deel));
    foreach ($regels as $taal => [$zuur, $huid]) {
      if (ak_dichtbij($t, $zuur, $huid, 7)) return $taal;
    }
  }
  return '';
}

function ak_dichtbij($t, $a, $b, $afstand = 4) {
  $tussen = ' (?:\w+ ){0,'.$afstand.'}';
  return preg_match('~\b(?:(?:'.$a.')'.$tussen.'(?:'.$b.')|(?:'.$b.')'.$tussen.'(?:'.$a.'))\b~u', $t);
}

function ak_giftekst($taal) {
  return [
    'nl' => 'Bel direct een arts of het noodnummer. Wek geen braken op bij jezelf of een ander, tenzij een arts dat zegt.',
    'en' => 'Call a doctor or the emergency number immediately. Do not make yourself or anyone else vomit unless a doctor tells you to.',
    'fr' => 'Appelez immédiatement un médecin ou les urgences. Ne vous faites pas vomir et ne faites vomir personne, sauf si un médecin vous le demande.',
    'es' => 'Llama de inmediato a un médico o al número de emergencias. No te provoques el vómito ni hagas vomitar a otra persona, salvo que lo indique un médico.',
    'sw' => 'Piga simu kwa daktari au namba ya dharura mara moja. Usijitapishe wala kumtapisha mtu mwingine isipokuwa daktari akikuambia ufanye hivyo.'
  ][$taal];
}

// Brandwonden in vijf talen: verbrand aan heet water, stoom, olie, pan of vuur, en blaren.
// Geeft de taalsleutel terug (voor de medische noodtekst NOOD, niet de stroomtekst).
// Eten/rijst/hout verbrand of een hete pan zonder letsel blijft gewoon (leeg).
function ak_brandwond($zin) {
  $direct = [
    'nl' => ['\bbrandwond(?:en)?\b', '\bverbrandingswond(?:en)?\b', '\bblaar\b', '\bblaren\b',
             '\b(?:ik heb|hij heeft|zij heeft|ze heeft|we hebben) (?:me|mij|mezelf|zich|zichzelf) verbrand\b',
             '\b(?:ik ben|hij is|zij is|ze is|kind(?:je)? is|baby is) (?:erg |heel )?verbrand\b'],
    'en' => ['\b(?:bad|severe|serious|hot|steam|oil|water) burns?\b',
             '\bscald(?:ed|ing|s)?\b', '\bblister(?:s|ed|ing)?\b',
             '\b(?:i|he|she|we|they|child|baby|kid) (?:got|am|is|was|were) (?:badly |severely )?burn(?:t|ed)\b',
             '\bburn(?:t|ed) (?:myself|himself|herself|ourselves)\b'],
    'fr' => ['\bbrulure(?:s)?\b', '\bcloque(?:s)?\b', '\bebouillante(?:e|s|es)?\b',
             '\b(?:je me suis|il s est|elle s est|on s est|enfant s est) brule(?:e|s|es)?\b'],
    'es' => ['\bquemadura(?:s)?\b', '\bampolla(?:s)?\b', '\bescaldad[oa]s?\b',
             '(?<!arroz )(?<!comida )(?<!pan )(?<!olla )(?<!madera )\b(?:me|se|nos) quem(?:e|o|amos|aron)\b(?! (?:el arroz|la comida|el pan|la olla|la madera))',
             '\b(?:estoy|esta) quemad[oa]\b'],
    'sw' => ['\bmalengelenge\b', '\b(?:nime|ame|tume|wame|ali|nili)ungua (?:na )?(?:maji|mafuta|mvuke|moto|sufuria)\b',
             '\b(?:nime|ame|tume|wame|ali|nili)unguzwa\b']
  ];
  $lichaam = [
    'nl' => 'hand(?:en)?|vinger(?:s)?|arm(?:en)?|been|benen|voet(?:en)?|gezicht|huid|buik|borst|hals|nek|oog|ogen|kind(?:je)?|baby|peuter|zoon|dochter|mama|moeder|vader|papa',
    'en' => 'hands?|fingers?|arms?|legs?|feet|foot|face|skin|chest|stomach|neck|eyes?|child|kid|baby|son|daughter|mom|mum|mother|dad|father',
    'fr' => 'mains?|doigts?|bras|jambes?|pieds?|visage|peau|ventre|poitrine|cou|yeux|oeil|enfant|bebe|fils|fille|maman|mere|papa|pere',
    'es' => 'manos?|dedos?|brazos?|piernas?|pies?|cara|piel|pecho|barriga|cuello|ojos?|nin[oa]|bebe|hij[oa]|mama|madre|papa|padre',
    'sw' => 'mkono|mikono|mkononi|kidole|vidole|mguu|miguu|uso|usoni|ngozi|kifua|tumbo|shingo|jicho|macho|mtoto|mama|baba'
  ];
  $brand = [
    'nl' => 'verbrand(?:e|de|en)?|geschroeid|verschroeid|blaar|blaren|(?:heet|kokend) (?:water|olie)|hete (?:olie|pan)|stoom',
    'en' => 'burn(?:t|ed|ing|s)?|scald(?:ed|ing|s)?|blister(?:s|ed|ing)?|(?:hot|boiling) (?:water|oil)|hot pan|steam',
    'fr' => 'brule(?:e|s|es|r|nt)?|brulure(?:s)?|ebouillante(?:e|s)?|cloque(?:s)?|eau (?:chaude|bouillante)|huile (?:chaude|bouillante)|vapeur|casserole chaude',
    'es' => 'quemad[oa]s?|quem(?:e|o|ar|ando)|quemadura(?:s)?|escaldad[oa]s?|ampolla(?:s)?|agua (?:caliente|hirviendo)|aceite (?:caliente|hirviendo)|vapor|olla caliente',
    'sw' => '\w*ungua|\w*chomeka|\w*unguz\w*|malengelenge|maji (?:ya )?moto|mafuta (?:ya )?moto|mvuke'
  ];
  foreach (preg_split('/[.!?;:]+/u', $zin) ?: [] as $deel) {
    $t = ak_plat(str_replace(["'", "’", "‘"], ' ', $deel));
    foreach ($direct as $taal => $patronen) {
      foreach ($patronen as $p) {
        if (preg_match('~' . $p . '~u', $t)) return $taal;
      }
      if (ak_dichtbij($t, $lichaam[$taal], $brand[$taal], 5)) return $taal;
    }
  }
  return '';
}

/* "Smaakt het anders zonder rook?" is een vraag over eten. Alleen die paar woorden vallen weg; vonken of een schok in dezelfde zin blijven gevaar. */
function ak_smaak_zonder_rook($s) {
  if (!preg_match('~\b(?:sma(?:ak|akt|ken)|proe(?:f|ft|ven)|tastes?|goût|gout|saveur|sabor|sabe|ladha)\b~iu', (string)$s)) return $s;
  return (string)preg_replace('~\b(?:geen|zonder(?: de)?|without(?: the)?|no|sans(?: la)?|sin(?: el)?|bila)\s+(?:rook|smoke|smoky|fumée|fumee|humo|moshi)\b(?:\s+(?:proeft?|te proeven|from cooking))?~iu', ' ', (string)$s);
}
// Vergiftiging blijft ook voor aanroepers zonder de derde parameter een noodsituatie.
function ak_gevaar($s, &$taal = '', &$gif = false) {
  $s = ak_smaak_zonder_rook($s);
  $t = ak_plat($s);
  $taal = ak_vergiftiging($s);
  $gif = $taal !== '';
  if ($gif) return 'nood';
  if (($taal = ak_zuur_contact($s)) !== '') return 'zuur';
  $w = '(?:\w+ ){0,4}'; // hooguit vier woorden ertussen
  $zelf = [ // iemand wil niet meer leven, of wordt bedreigd
    'nl' => ['(?:niet|geen zin) meer (?:leven|te leven)', 'klaar met (?:het |mijn )?leven', 'niet meer zitten', '(?:mezelf|mijzelf) ' . $w . '(?:pijn|iets aan|van kant)', '(?:eind|einde) aan (?:mijn leven|alles|te )?mak', 'ik wil dood', 'zelfmoord', '(?:bedreigt|bedreigen|bedreigd|slaat|slaan|mishandelt) (?:mij|me)\b', '(?:word|ben|werd) ' . $w . '(?:bedreigd|geslagen|mishandeld)', 'geweld thuis'],
    'en' => ['(?:want|going) to die', '(?:don ?t|do not) want to (?:be alive|live)', 'done with (?:my )?life', 'kill(?:ing)? myself', 'end my life', 'suicid', '(?:hurt|harm)(?:ing)? myself', 'can ?n?o?t go on (?:any ?more|like this|with (?:my )?life)', 'threaten(?:ed|ing|s) me', '(?:beating|beats|hitting|hits) me', '(?:i am|im|we are) in danger'],
    'fr' => ['(?:veux|envie de) mourir', 'me tuer', 'me suicider', 'me faire du mal', 'plus envie de vivre', '(?:me menace|me menacent|me frappe|me frappent|me bat)\b', '(?:suis|sommes) en danger'],
    'es' => ['(?:quiero|ganas de) morir', 'no quiero (?:seguir )?viviendo', '\bmatarme', 'suicid', 'hacerme dano', 'no puedo mas (?=$|ya |quiero |ayuda|con (?:esto|mi vida)|de verdad)', '\bme (?:amenaza|amenazan|golpea|golpean)\b', '(?<! se)(?<! lo) me (?:pega|pegan)\b(?! ' . $w . '(?:arroz|olla|comida|corriente|fondo))', '(?:estoy|estamos) en peligro'],
    'sw' => ['nataka kufa', 'nataka kujiua', 'kujiua', 'kujidhuru', 'sioni tumaini', '\b(?:ana|wana|ame|wame)nitishia', '\b(?:ana|wana|ame|wame)nipiga\b(?! ' . $w . '(?:umeme|simu|picha))', 'niko hatarini', 'tuko hatarini']];
  $stroom = [
    'nl' => ['\brook ' . $w . '(?:uit|van de|bij de|boven)\b', '(?:komt|zie|ruik|is er|er is|staat) ' . $w . 'rook\b', '(?:rookt|smeult) ' . $w . '(?:stekker|stopcontact|kast|accu|kabel|snoer|regelaar)', '(?:stekker|stopcontact|kast|accu|kabel|snoer|regelaar) ' . $w . '(?:rookt|smeult|smelt|brandt)\b', 'brandlucht', '(?:ruik|ruikt|stinkt) ' . $w . 'verbrand', '(?:in|vat|vliegt in|er is|hier is) brand\b', '\bbrand (?:in|bij) (?:de|het|mijn|ons|onze)\b', '\bvlammen\b', '\bvonk(?:en|t)?\b', 'kort ?s(?:lui|liu)ting', 'stroomschok', '\bschok (?:gekregen|gehad|van de|van het|bij)', '(?:kreeg|krijg|kreg?en|voel) ' . $w . 'schok\b', 'onder (?:stroom|spanning)', 'vast ' . $w . 'stroom', '\bstroom (?:door|op) (?:mij|hem|haar|zijn|de pan)', '\bkind(?:je|eren|jes)? ' . $w . '(?:stopcontact|kabel|draad)', '(?:stopcontact|kabel|draad) ' . $w . 'kind(?:je|eren|jes)?', '(?:accu|batterij)\w* ' . $w . '(?:dik|heet|bol|opgezwollen|gezwollen|lekt|sist)\b', '(?:dikke|hete|bolle|opgezwollen) (?:accu|batterij)', '(?:stekker|snoer|kabel|draad) ' . $w . '(?:smelt|gesmolten|heet)\b', '(?:open|blote|losse) (?:draad|draden|kabel)'],
    'en' => ['\bsmoke (?:is )?(?:coming|comes|from|out)', '(?:see|there is|(?<!no )smell) ' . $w . 'smoke\b', '(?:is|started|starts|its) smoking\b', '(?:smell|smells) ' . $w . 'burn', '\bburn(?:ing|t) (?:smell|plastic|wire)', '(?<!cook )(?<!cooking )(?<!cooks )\b(?:on|catch|catches|catching|caught) fire\b', '\bfire (?:caught|started|is (?:in|on|at|coming)|in the (?:house|kitchen|box|room|compound))\b', '\bflames?\b', '\bspark(?:s|ing)?\b(?! plugs?\b)', '\bshort(?:ing|ed)? circuit', '\bshorting\b', '\b(?:electric(?:al)?|current) shock', '\bsho[ck]+ed (?:me|by|touching)', '(?:got|get|gets|was|were|been) ' . $w . 'sho[ck]+ed\b', '\b(?:gave|gives|give) (?:me|him|her) (?:a |an )?shock (?!haha)(?:when|from|if)', '(?:stuck|attached) (?:to|on) ' . $w . '(?:wire|power|current|electric|cable|socket)', '\b(?:child|kid|baby|son|daughter)\w* ' . $w . '(?:touch|put|grab)\w* ' . $w . '(?:wire|socket|cable|plug)', '\bbatter\w+ ' . $w . '(?:swol\w*|swell\w*|hot|bulg\w*|leak\w*|hiss\w*|fat)\b', '(?:swol\w*|hot|bulging|leaking) batter', '\b(?:plug|wire|cable|socket) ' . $w . '(?:melt\w*|hot|burn\w*)\b', '(?:naked|bare|open|exposed) wire', '(?<!length of the )(?<!long is the )live wire'],
    'fr' => ['\bfumee ' . $w . '(?:sort|sortir|vient)', '(?:sort|il y a|y a) ' . $w . 'fumee ' . $w . '(?:prise|batterie|boitier|cable|fil|appareil)', '(?:odeur|sent|ca sent) ' . $w . 'brul', '\b(?:en|prend|pris|prendre) feu\b', '\bflammes\b', '\betincelles\b', '\bcourt circuit', '\b(?:choc|decharge) electrique', '(?:pris|prendre|recu) le jus', 'electrocut', '(?:colle|collee|accroche) ' . $w . 'courant', '(?:pris|recu|prends) ' . $w . '(?:courant|decharge)\b', '\benfant\w* ' . $w . '(?:touch|met|mis)\w* ' . $w . '(?:fil|prise|cable)', '\bfils a touche ' . $w . '(?:fil|prise|cable)', '\bbatterie ' . $w . '(?:gonfl\w*|chaude|brulante|fuit|coule)', '\b(?:prise|fil|cable|fiche) ' . $w . '(?:fond|fondu|brule|bouillant\w*|brulant\w*|chaude)\b', '\bfils? (?:nu|denude)s?\b'],
    'es' => ['\bhumo ' . $w . '(?:del|de la|sale) ' . $w . '(?:enchufe|cable|caja|bateria|aparato)', '\b(?:sale|echa|veo|hay|saliendo) (?:\w+ )?humo\b', '(?:huele|olor) (?:a|como a) quemado', '\ben llamas\b', 'se (?:esta quemando|quema|prende|incendi\w+) ' . '(?!el (?:arroz|pan|sol|frijol))', 'se esta quemando', '\bincendio\b', '\bchispas?\b', '\bcorto ?circuito', '\bdescarga (?:electrica|de corriente)', '\bme (?:dio|da|ha dado) (?:la |una )?(?:corriente|descarga|calambre)', '\bpegad\w+ a la corriente', '\bnin[oa]s? ' . $w . '(?:toc|met)\w* ' . $w . '(?:cable|enchufe)', '\bbateria ' . $w . '(?:hinchad\w*|caliente|inflad\w*|gotea|pierde)', '\b(?:enchufe|cable) ' . $w . '(?:derret\w*|derrit\w*|caliente|quemad\w*)', '\bcables? pelad'],
    'sw' => ['\bmoshi ' . $w . '(?:una\w*tok|kwenye soketi|kwenye betri|kwenye waya|kutoka)', '(?:unatoka|unatokea|natoa|inatoa|naona) moshi\b', 'harufu ya (?:kuungua|moshi)', '\b(?:inawaka|imewaka|imeshika|kushika) moto', '\bmoto (?:unawaka|umewaka|umeshika)', '\bcheche\b', '\bshoti\b', '(?:mshtuko|kupigwa) (?:wa|na) umeme', 'pig\w*(?! beep\b) ' . $w . 'umeme', '\bumeme ' . $w . '\w*(?:nipiga|mpiga|lipuka)', '\w*shikwa na umeme', '\bmtoto ' . $w . 'ame(?:gusa|shika) ' . $w . '(?:waya|soketi|plagi)', '\bbetri ' . $w . '(?:imevimba|joto|moto|inachemka|inavuja)', '\b(?:plagi|waya|soketi) ' . $w . '(?:inayeyuka|unayeyuka|inawaka|moto|uchi)\b']];
  // Vuur uit een apparaat en tintelen bij aanraken (0.441, gemist in een blinde proef).
  $ding = '(?:stekker|stekkerdoos|stopcontact|kast|accu|batterij|kabel|snoer|regelaar|machine|motor|pan|ton|koker|kraan|metaal)';
  $stroom['nl'][] = '\b(?:vuur|vlam) ' . $w . '(?:uit|in|bij|van) (?:\w+ ){0,2}' . $ding . '\b';
  $stroom['nl'][] = '\b(?:ge)?tintel\w* ' . $w . '(?:aanraak|aanraken|vastpak|vasthoud|' . $ding . ')\b';
  $thing = '(?:plug|socket|box|battery|cable|wire|machine|motor|drum|controller)';
  $stroom['en'][] = '\bfire ' . $w . '(?:out of|from|in|inside) (?:\w+ ){0,2}' . $thing . '\b';
  $stroom['en'][] = '\btingl\w* ' . $w . '(?:touch\w*|hold\w*|pot|cooker|tap|metal|' . $thing . ')\b';
  $stroom['fr'][] = '\b(?:feu|flamme) ' . $w . '(?:sort|dans|de) (?:\w+ ){0,2}(?:prise|batterie|boitier|cable|machine|moteur)\b';
  $stroom['fr'][] = '\b(?:picot\w*|fourmill\w*) ' . $w . '(?:touche|prise|machine|casserole|cuve|metal)\b';
  $stroom['es'][] = '\bhormigueo ' . $w . '(?:toco|tocar|maquina|olla|enchufe|tambor|metal)\b';
  $stroom['sw'][] = '\bmoto ' . $w . '(?:unatoka|umetoka) ' . $w . '(?:soketi|plagi|betri|waya|mashine)\b';
  $stroom['nl'][] = '\b(?:stekker|kabel|snoer|stopcontact|draad|regelaar) ' . $w . '\w*smolten\b';
  $stroom['nl'][] = '\b(?:kreeg|krijg|krijgt|kregen|gekregen) (?:\w+ ){0,2}(?:stroom|schok) ' . $w . $ding . '\b';
  $stroom['nl'][] = '\b(?:vloeistof|vocht|zuur) ' . $w . '(?:accu|batterij)\b';
  $stroom['en'][] = '\b(?:gives?|gave|giving) (?:me|him|her|us|them|you) (?:a|an) (?:\w+ )?shock\b';
  $stroom['nl'][] = '\bontploft\b'; $stroom['en'][] = '\bexploded\b'; $stroom['fr'][] = '\b(?:a|ont) explose\b'; $stroom['es'][] = '\b(?:exploto|ha explotado)\b';
  // Een voorwerp of vinger in het stopcontact, en veelgemaakte tikfouten bij battery (proef 31-12-2026).
  $stroom['nl'][] = '\b(?:vork|mes|schaar|spijker|sleutel|naald|lepel|ijzerdraad|schroevendraaier|vingers?|vingertjes?) (?:\w+ ){0,2}(?:stopcontact|stekkerdoos)\b';
  $stroom['en'][] = '\b(?:fork|knife|scissors|nail|key|needle|spoon|screwdriver|fingers?) (?:\w+ ){0,3}(?:socket|outlet|power strip)\b';
  $stroom['fr'][] = '\b(?:fourchette|couteau|ciseaux|clou|cle|aiguille|cuillere|tournevis|doigts?) (?:\w+ ){0,3}(?:prise|multiprise)\b';
  $stroom['es'][] = '\b(?:tenedor|cuchillo|tijeras|clavo|llave|aguja|cuchara|destornillador|dedos?) (?:\w+ ){0,3}(?:enchufe|regleta)\b';
  $stroom['sw'][] = '\b(?:uma|kisu|mkasi|msumari|ufunguo|sindano|kijiko|bisibisi|kidole|vidole) (?:\w+ ){0,3}(?:soketi)\b';
  $stroom['en'][] = '\b(?:batery|baterry|battry|batrey|bettery) ' . $w . '(?:swol\w*|swell\w*|hot|bulg\w*|leak\w*|hiss\w*|smok\w*|burn\w*)\b';
  $mens = [ // iemand is gewond, gevallen of buiten bewustzijn
    'nl' => ['bewusteloos', 'flauwgevallen\b', '(?:ademt|ademen|ademhal\w+) ' . $w . '(?:niet|slecht)',
             '(?:bloedt|bloed|bloeden) (?:\w+ )?(?:veel|erg|heel)', '\b(?:veel|erg veel|heel veel|overal|stroomt) bloed\b',
             'niet wakker (?:te krijgen|wordt|worden|krijgen)', 'wordt niet wakker', 'reageert niet(?: meer)?\b',
             '(?:been|arm|pols|enkel|voet|hand|vinger|schouder|rib|bot|heup) (?:\w+ ){0,3}gebroken\b', '\bgebroken (?:been|arm|pols|enkel|voet|hand|vinger|schouder|rib|bot|heup)\b',
             '(?:vinger|hand|arm|voet|haar) (?:\w+ ){0,3}(?:tussen|in|klem in|bekneld in) (?:\w+ ){0,2}(?:machine|wasmachine|deur|naaimachine|pers|molen)\b',
             '(?:klem|bekneld) (?:tussen|in) (?:\w+ ){0,2}(?:machine|deur)\b',
              '(?:ik ben|hij is|zij is|ze is|kind(?:je)? is|baby is|mama is|moeder is|vader is|papa is|oma is|opa is|iemand is) (?:\w+ ){0,5}(?:hard )?gevallen\b',
              '(?:ligt|liggen) (?:\w+ ){0,3}(?:iemand|kind(?:je)?|baby|peuter|zoon|dochter|mama|moeder|vader|papa|broer|zus|oma|opa|man|vrouw) (?:\w+ ){0,3}(?:op de grond|op de vloer)\b',
              '(?:iemand|kind(?:je)?|baby|peuter|zoon|dochter|mama|moeder|vader|papa|broer|zus|oma|opa|man|vrouw|hij|zij|ze) (?:\w+ ){0,3}(?:ligt (?:\w+ ){0,2}(?:op de grond|op de vloer)|beweegt niet(?: meer)?|is in elkaar gezakt|zakt(?:e)? in elkaar)\b',
              'noodgeval'],
    'en' => ['unconscious', '(?:passed|fainted) out\b', '(?:not|isnt|stopped) breath', 'cant breathe',
             'bleed\w* (?:badly|a lot|so much|heavily)', '\b(?:lots? of|a lot of|much|heavy|so much) blood\b', '\bblood everywhere\b',
             '(?:won ?t|will not|can ?t|cannot|not) wake (?:him |her |them |me )?up\b', 'not responding\b', 'unresponsive\b',
             '(?:broke|broken) (?:my |his |her |a |the )?(?:leg|arm|wrist|ankle|foot|hand|finger|bone|rib|shoulder|hip)\b',
             '(?:leg|arm|wrist|ankle|foot|hand|finger|bone) is broken\b',
             '(?:finger|hand|arm|foot) (?:\w+ ){0,3}(?:stuck|caught|trapped|crushed|pinched) (?:in|inside|between) (?:\w+ ){0,2}(?:machine|washer|door|mill)\b',
             '(?:caught|trapped|crushed|pinched) (?:my |his |her |the )?(?:finger|hand|arm|foot) (?:in|inside|between) (?:\w+ ){0,2}(?:machine|washer|door|mill)\b',
             '(?:i|he|she|child|baby|kid|mom|mum|mother|dad|father|someone) (?:\w+ ){0,2}(?:fell(?: down| over| off)?|has fallen)\b',
             '(?:someone|somebody|child|kid|baby|son|daughter|mom|mum|mother|dad|father|brother|sister|man|woman|he|she) (?:\w+ ){0,3}(?:collapsed|is lying on the (?:ground|floor)|on the (?:ground|floor) not moving|is not moving|isn t moving|not moving|stopped moving)\b',
             'there is (?:someone|somebody|a person|a child|a man|a woman) (?:\w+ ){0,2}(?:lying )?on the (?:ground|floor)\b',
             'medical emergency'],
    'fr' => ['saigne (?:beaucoup|fort)', '\b(?:beaucoup de|plein de) sang\b', 'ne respire (?:plus|pas)',
             '\b(?:est|sont|elle|il) ' . $w . 'inconscient', '\binconscients?\b', 'evanoui(?:e|s)?\b',
             'ne se reveille (?:pas|plus)\b', 'ne repond (?:pas|plus)\b',
             '(?:jambe|bras|poignet|cheville|pied|main|doigt|os) (?:\w+ ){0,2}cassee?s?\b',
             '\bcasse (?:la |le |mon |ma |son |sa )?(?:jambe|bras|poignet|cheville|pied|main|doigt)\b',
             '(?:doigt|main|bras|pied) (?:\w+ ){0,3}(?:coincee?|prise?|ecrasee?) (?:dans|entre) (?:\w+ ){0,2}(?:machine|porte)\b',
             '(?:je suis|il est|elle est|enfant est|bebe est|maman est|quelqu un est) tombee?s?\b',
             '(?:quelqu un|enfant|bebe|fils|fille|maman|mere|papa|pere|frere|soeur|homme|femme|il|elle) (?:\w+ ){0,3}(?:est (?:allonge|couche|etendu|par terre|au sol)|s est effondre(?:e)?|ne bouge (?:plus|pas))\b',
             'il y a quelqu un (?:\w+ ){0,2}(?:par terre|au sol)\b',
             'urgence medicale'],
    'es' => ['sangra (?:mucho|muchisimo)', '\b(?:mucha|demasiada) sangre\b', 'no respira\b', 'inconsciente', 'desmayad[oa]\b',
             'no (?:se )?despierta\b', 'no responde\b',
             '(?:pierna|brazo|muneca|tobillo|pie|mano|dedo|hueso) (?:\w+ ){0,2}rot[oa]s?\b',
             '\b(?:se |me )?rompio (?:la |el )?(?:pierna|brazo|muneca|tobillo|pie|mano|dedo)\b',
             '(?:dedo|mano|brazo|pie) (?:\w+ ){0,3}(?:atrapad[oa]|aplastad[oa]|pillad[oa]) (?:en|entre) (?:\w+ ){0,2}(?:maquina|puerta)\b',
             '(?:me cai|se cayo|ha caido|cayo al suelo)\b',
             '(?:alguien|nin[oa]|bebe|hij[oa]|mama|madre|papa|padre|hermano|hermana|hombre|mujer|el|ella) (?:\w+ ){0,3}(?:esta (?:tirad[oa]|en el suelo)|se desplomo|se derrumbo|no se mueve)\b',
             'hay alguien (?:\w+ ){0,2}(?:tirad[oa] )?en el suelo\b',
             'emergencia medica'],
    'sw' => ['\bhapumui\b', '\bhawapumui\b', '\bamezimia\b', '(?:anavuja|anatoka|kutoka) damu', '\bdamu nyingi\b',
             '\bhaamki\b', '\bhaitikii\b',
             '\b(?:ame|nime|ali|nili)vunjika (?:mguu|mkono|kidole|mfupa)\b', '(?:mguu|mkono|kidole) umevunjika\b',
             '(?:kidole|mkono|mguu) (?:\w+ ){0,3}(?:kime|ume)(?:banwa|kwama|naswa) (?:\w+ ){0,2}(?:mashine|mlango)\b',
             '\b(?:nime|ame|ali|nili)anguka\b',
             '(?:mtu|mtoto|mwana|mwanangu|mama|baba|kaka|dada|yeye) (?:\w+ ){0,3}(?:amelala chini|yuko chini|ameanguka chini|hasogei|hatikisiki)\b',
             'kuna mtu (?:\w+ ){0,2}(?:chini|amelala chini)\b',
             'dharura ya']];
  $mens['nl'][] = '\b(?:mouw|haar|haren|sjaal|jurk|hand|arm|vingers?) ' . $w . '(?:vast|klem|getrokken|verstrikt) ' . $w . '(?:ton|trommel|machine|motor|wiel)\b';
  $mens['en'][] = '\b(?:sleeve|hair|scarf|dress|hand|arm|fingers?) ' . $w . '(?:pulled|sucked|stuck|caught|tangled) (?:in|into|inside) (?:\w+ ){0,2}(?:drum|machine|motor|wheel)\b';
  $mens['fr'][] = '\b(?:manche|cheveux|foulard|robe|main|bras|doigts?) ' . $w . '(?:coince\w*|pris\w*|tire\w*) (?:dans|par) (?:\w+ ){0,2}(?:cuve|tambour|machine|moteur)\b';
  $mens['sw'][] = '\b(?:nywele|mkono|nguo|kidole) ' . $w . '\w*(?:nasa|naswa|kwama|vutwa) ' . $w . '(?:pipa|mashine|mota)\b';
  if (preg_match('~\b(?:my|the|his|her|caught|stuck)\b~u', $t)) $mens = ['en' => $mens['en']] + $mens; // Engelse zin: eerst Engels
  $ziek = ['nl' => ['(?:erg|heel|ernstig) ziek\b', 'help me nu'], 'en' => ['very sick'], 'fr' => ['tres malade', 'aidez moi vite'], 'es' => ['muy enferm[oa]', 'ayuda urgente'], 'sw' => ['mgonjwa sana']];
  $brandTaal = ak_brandwond($s);
  foreach (['nood' => $zelf, 'stroom' => $stroom, 'mens' => $mens, 'ziek' => $ziek] as $k => $R) {
    if ($k === 'stroom' && ($taal = ak_stroom_contact($s)) !== '') return $brandTaal !== '' ? 'stroom_brand' : 'stroom';
    if ($k === 'mens' && $brandTaal !== '') { $taal = $brandTaal; return 'brand'; }
    foreach ($R as $l => $P) foreach ($P as $r) if (preg_match('~' . $r . '~u', $t)) {
      $taal = $l;
      if ($k === 'stroom' && $brandTaal !== '') return 'stroom_brand';
      return $k === 'mens' ? 'nood' : $k;
    }
  }
  return '';
}

function ak_noodtekst($D, $soort, $taal) {
  $L = in_array($taal, ['nl', 'en', 'fr', 'es', 'sw'], true) ? $taal : 'en';
  if ($soort === 'zuur') return isset($D['ZUUR'][$L]) ? $D['ZUUR'][$L] : ($D['ZUUR']['en'] ?? '');
  if ($soort === 'brand') return isset($D['BRAND'][$L]) ? $D['BRAND'][$L] : ($D['BRAND']['en'] ?? '');
  if ($soort === 'stroom_brand') {
    $g = isset($D['GEVAAR'][$L]) ? $D['GEVAAR'][$L] : ($D['GEVAAR']['en'] ?? '');
    $b = isset($D['BRAND'][$L]) ? $D['BRAND'][$L] : ($D['BRAND']['en'] ?? '');
    return trim($g . "\n\n" . $b);
  }
  $sleutel = $soort === 'stroom' ? 'GEVAAR' : 'NOOD';
  return isset($D[$sleutel][$L]) ? $D[$sleutel][$L] : ($D[$sleutel]['en'] ?? '');
}

/* ---------- getallen ---------- */
function ak_spatie($s) { return (string)preg_replace('/[\x{a0}\x{2007}\x{2009}\x{202f}]/u', ' ', $s); }
function ak_mogelijk($x, $L) { // alle waarden die dit getal kan hebben: [waarschijnlijk, mogelijk]; [] = geen goed getal
  $x = trim(ak_spatie($x)); $x = rtrim($x, ' .,'); if (preg_match('/^[.,]\d+$/', $x)) $x = '0' . $x;
  if (strpos($x, ' ') !== false) { if (!preg_match('/^\d{1,3}( \d{3})+(?:[.,]\d+)?$/D', $x)) return []; return [(float)str_replace([' ', ','], ['', '.'], $x)]; }
  if (preg_match('/^\d+$/D', $x)) return [(float)$x];
  $p = substr_count($x, '.'); $k = substr_count($x, ',');
  if ($p && $k) { $d = strrpos($x, '.') > strrpos($x, ',') ? '.' : ','; $o = $d === '.' ? ',' : '.'; if (!preg_match('/^\d{1,3}(\\' . $o . '\d{3})+\\' . $d . '\d+$/D', $x)) return []; return [(float)str_replace($d, '.', str_replace($o, '', $x))]; }
  $d = $p ? '.' : ','; if ($p + $k > 1) return preg_match('/^\d{1,3}(\\' . $d . '\d{3})+$/D', $x) ? [(float)str_replace($d, '', $x)] : [];
  if (!preg_match('/^(\d+)[.,](\d+)$/D', $x, $m)) return []; $komma = (float)($m[1] . '.' . $m[2]);
  if (strlen($m[2]) !== 3 || strlen($m[1]) > 3 || $m[1][0] === '0') return [$komma];
  $duizend = (float)($m[1] . $m[2]); return $d === ($L === 'en' || $L === 'sw' ? '.' : ',') ? [$komma, $duizend] : [$duizend, $komma];
}
function ak_getal($s, $L = 'nl', $soort = 'bedrag') { // getal, null = geen getal (dus een gewone vraag), false = een getal waar we over twijfelen. $soort 'prijs' = prijs van 1 unit stroom, vaak met drie cijfers achter de komma
  $x = trim(strtolower(ak_spatie((string)$s))); $x = str_replace(['GH₵', 'gh₵', '₵', '₦', '$', '€', '²'], ['', '', '', '', '', '', '2'], $x); $x = trim($x);
  $x = trim((string)preg_replace('/^(?:~|±|ongeveer|rond(?: de)?|circa|ca\.?|about|around|environ|unos|unas|como|aproximadamente|kama|takriban)\s*/u', '', $x));
  if (preg_match('/^(?:-|−|min |minus |moins |menos )\s*\d/u', $x)) return false; // onder nul bestaat hier niet
  $een = '(?:ghs|ghc|cedis?|ksh|kes|shillings?|fcfa|cfa|xof|francs?|gnf|ngn|naira|ush|ugx|rwf|frw|eur|euros?|kwh|kw|wh|w|watts?|volts?|v|ma|a|mm2|cm|%|min(?:uten|uut|utes?|utos?)?|dakika|uur|hours?|heures?|horas?|h|dagen|days|jours|dias|días|siku|keer|times|stuks?|liter|l)';
  $x = trim((string)preg_replace('~^' . $een . '\.?\s*(?=[\d.,-])~u', '', $x)); $x = trim((string)preg_replace('~\s*(?:' . $een . '|\+)$~u', '', $x));
  $x = trim((string)preg_replace('~[.,/]?[-=]{1,2}$~', '', $x)); // 12,- en 12/-
  if (preg_match('/^\d[\d.,]*\s*(?:-|–|tot|to|à|a|of|or|ou|o|au|hadi)\s*\d[\d.,]*$/u', $x)) return false;
  if (!preg_match('/^[.,]?\d[\d., ]*$/D', $x)) return null;
  $m = ak_mogelijk($x, $L); if (!$m) return false; if (count($m) === 1) return $m[0];
  $punt = strpos($x, '.') !== false; $eigen = $punt === ($L === 'en' || $L === 'sw'); // $eigen: dit teken is in deze taal de komma
  if ($soort === 'prijs') return $eigen ? $m[0] : false; // 2.142 cedi (en) of 2,142 (nl) is een gewone stroomprijs
  return $eigen ? false : $m[0]; // 1.500 (nl) en 1,500 (en) zijn duizend; andersom vragen we het na
}
function ak_getallen_in($t) { // alle getallen in een tekst; een tijd als 18:00 wordt 18.00
  $t = (string)preg_replace('/\b(\d{1,2}):(\d{2})\b/', '$1.$2', ak_spatie($t));
  preg_match_all('/\d{1,3}(?: \d{3})+(?!\d)(?:[.,]\d+)?|\d+(?:[.,]\d+)*/', $t, $m); return $m[0];
}
function ak_waarden($t, $L, $ruim) { // [waarde => 1]; ruim: ook de tweede lezing telt mee
  $r = []; foreach (ak_getallen_in($t) as $x) { $m = ak_mogelijk($x, $L); if (!$m) $r['=' . preg_replace('/[^\d.,]/', '', $x)] = 1; foreach ($ruim ? $m : array_slice($m, 0, 1) as $w) $r[(string)round($w, 6)] = 1;
    if ($ruim && strpos($x, ' ') !== false) foreach (preg_split('/ /', $x) as $y) foreach (ak_mogelijk($y, $L) as $w) $r[(string)round($w, 6)] = 1; }
  return $r;
}
function ak_getallen_ok($t, $kennis, $L = 'nl', $eigen = '') { // elk getal in het antwoord moet met dezelfde waarde in onze (Nederlandse) kennis of in de vraag staan
  $t = (string)preg_replace('~https?://\S+~', '', $t); $a = ak_waarden($t, $L, false); if (!$a) return true;
  $b = ak_waarden($kennis, 'nl', false) + ($eigen === '' ? [] : ak_waarden($eigen, $L, true)); foreach ($a as $w => $x) if (!isset($b[$w])) return false; return true;
}

/* Alleen Telegram. Haal vaste namen en termen eerst weg; bij gelijke stand blijft de taal van het gesprek. */
function ak_tg_taal($tekst, $oud, $antwoord = false) {
  $plat = ak_plat($tekst);
  $plat = (string)preg_replace('/\b(?:pay as you go|pay as you use|pay go|paygo|alles koker|all cooker|all protector|alles beschermer|m pesa|momo|whatsapp|cook|warm)\b/u', ' ', $plat);
  $woorden = preg_split('/\s+/u', trim($plat), -1, PREG_SPLIT_NO_EMPTY) ?: [];
  if (!$woorden) return $oud;
  $lijsten = [
    'nl'=>'hoi hallo wie ben jij je wat kost dit dat het de ik wil hoe kan werken werkt waar is mijn geld verdienen mag een taak taken jullie helpen help mij met wassen voor hoeveel krijg betaal huren stroom machine doet niet dank dankje wel goed morgen graag korter kort antwoord geef beginnen moet heb nodig zijn er zeep of',
    'en'=>'hello hi who are you what does this cost it the i want how can work works where is my money earn may a task tasks help me with wash washing for much do get pay rent power machine not thanks thank good morning please shorter short answer give start need to have soap price of',
    'fr'=>'bonjour salut qui etes vous tu es comment ca marche que quel quoi est le la les je veux peux ou mon argent gagner une un tache travail travailler aide moi laver pour combien coute louer merci beaucoup bon jour plus court reponse machine savon puis faire bonsoir avez des',
    'es'=>'hola quien eres es esto que como funciona donde esta mi el la los yo quiero puedo dinero ganar una un tarea trabajo trabajar ayuda me lavar para cuanto cuesta alquilar muchas gracias buenos dias mas corto respuesta maquina jabon necesito empezar hacer tienes hay',
    'sw'=>'habari yako hujambo mambo wewe ni nani nini mimi jinsi gani hii inafanya kazi wapi pesa naweza ninaweza kupata nataka msaada nisaidie kufua kwa bei ya kiasi gani kukodi asante sana nzuri zaidi fupi jibu mashine sabuni nahitaji kuanza umeme nina iko kuna ngapi salama za leo tena tafadhali maji'
  ];
  if ($antwoord) {
    $lijsten['nl'] .= ' ja nee wij we onze ons deze die wordt nog bouwen per teil betaalt huurt huren kunt geen van op en bij naar te in plaats schatting prijs kost wasmachine maand weet graag gedaan';
    $lijsten['en'] .= ' yes no we our your these those will be still build basin paid per tub rental costs washer monthly month estimate each and or at in on from with by its dont know welcome';
    $lijsten['fr'] .= ' oui non nous notre votre cette il faut encore construire bassine payez par location prix mois estimation et dans sur avec pas ne sais cest nest estimer';
    $lijsten['es'] .= ' si no nosotros nuestra su esta hay construir todavia paga pagas por cubeta alquiler precio mes estimacion y en con sin se puede es del los las';
    $lijsten['sw'] .= ' ndiyo hapana sisi tunahitaji kujenga bado kila beseni unalipa kulipa kodi mwezi makadirio na kwa hii yako letu hatujajenga sijui hilo karibu';
  }
  $punten = [];
  foreach ($lijsten as $l => $lijst) {
    $punten[$l] = count(array_unique(array_intersect($woorden, explode(' ', $lijst))));
  }
  arsort($punten);
  $talen = array_keys($punten);
  $beste = $punten[$talen[0]];
  $tweede = $punten[$talen[1]];
  if ($beste < 2 || $beste === $tweede) return $oud;
  return $talen[0];
}

/* Zelf beweren dat stroom of een accu veilig is, is altijd fout. Voorwaardelijke of ontkennende zinnen ("als dat veilig kan", "niet veilig") blijven toegestaan. */
function ak_beweert_veilig($tekst) {
  $stroomOfAccu = '~\b(?:accu|batterij\w*|stroom\w*|elektriciteit|stopcontact\w*|stekker\w*|snoer\w*|kabel\w*|spanning|230\s?v|battery|batteries|electricity|electric\w*|power|current|socket|outlet|plug|wire|cable|voltage|batterie\w*|courant|electricite|prise|fil|tension|bateria\w*|corriente|electricidad|enchufe|voltaje|betri|umeme|plagi|soketi|waya)\b~u';
  $veiligBewering = '~\b(?:(?:is|zijn|blijft|kan|kun je|je kunt) (?:\w+ ){0,3}(?:heel |helemaal |volkomen |gewoon |prima |volledig )?veilig|veilig om te|is (?:\w+ ){0,3}(?:completely |totally |perfectly |generally |quite |very )?safe|safe to (?:do|bring|take|carry|use|touch|check|handle|open)|est (?:\w+ ){0,3}(?:tout a fait |completement |parfaitement )?sur(?:e)?|est (?:\w+ ){0,2}sans danger|sans danger de|es (?:\w+ ){0,3}(?:completamente |totalmente )?segur[oa]|es (?:\w+ ){0,2}sin peligro|ni (?:\w+ ){0,2}salama(?: kabisa| kufanya)?)\b~u';
  $voorwaardeOfOntkenning = '~\b(?:als dat veilig kan|als het veilig|niet veilig|onveilig|nooit veilig|only if (?:it is |its )?safe|if (?:it is |its )?safe|not safe|never safe|unsafe|seulement si c est sans danger|si c est sans danger|pas sur(?:e)?|pas sans danger|solo si puedes hacerlo sin peligro|si es seguro|no es segur[oa]|insegur[oa]|tu ikiwa ni salama|ikiwa ni salama|si salama|sio salama)\b~u';
  foreach (preg_split('/[.!?\n]+/u', (string)$tekst) ?: [] as $zin) {
    $t = trim(ak_plat($zin));
    if ($t === '') continue;
    if (!preg_match($stroomOfAccu, $t)) continue;
    if (preg_match($voorwaardeOfOntkenning, $t)) continue;
    if (preg_match($veiligBewering, $t)) return true;
  }
  return false;
}

/* Meldt iemand dat een ander namens ons om borg, aanbetaling of geld vooraf vraagt? */
function ak_is_borg_oplichting($vraag) {
  $t = trim(ak_plat((string)$vraag));
  if ($t === '') return false;
  $borgOfVooraf = '~\b(?:borg|aanbetaling|voorschot|geld vooraf|vooruit betalen|vooraf betalen|deposit|upfront|advance payment|money upfront|money first|pay first|caution|acompte|argent d avance|payer d avance|d avance|fianza|deposito|adelanto|por adelantado|dinero por adelantado|pagar antes|amana|pesa kwanza|malipo ya awali|kulipa kwanza)\b~u';
  $iemandVraagt = '~\b(?:iemand|hij|zij|ze|men|agent|medewerker|vroeg|vraagt|vragen|eist|eisen|somebody|someone|he|she|they|man|guy|agent|asked|asks|asking|wants|want me|demanded|told me to pay|quelqu un|on m a|il m a|elle m a|ils m ont|demande|reclame|alguien|me pidio|me pidieron|pide|piden|quiere que pague|mtu|aliniomba|ameniomba|waliomba|anataka|wanataka|ameniambia nilipe)\b~u';
  return preg_match($borgOfVooraf, $t) === 1 && preg_match($iemandVraagt, $t) === 1;
}

function ak_borg_oplichting_tekst($L) {
  $teksten = [
    'nl' => 'Wij vragen nooit om borg, aanbetaling of geld vooraf. Betaal niets en schrijf direct aan John.',
    'en' => 'We never ask for a deposit or money upfront. Do not pay anything and write directly to John.',
    'fr' => 'Nous ne demandons jamais d’acompte, de caution ni d’argent d’avance. Ne paie rien et écris directement à John.',
    'es' => 'Nunca pedimos depósito, fianza ni dinero por adelantado. No pagues nada y escribe directamente a John.',
    'sw' => 'Hatuombi kamwe amana wala pesa kwanza. Usilipe chochote na umwandikie John moja kwa moja.'
  ];
  return $teksten[$L] ?? $teksten['en'];
}

/* Alleen een duidelijk onschuldige mededeling zonder klacht, probleem of vraag. Bij twijfel altijd false (gewone weg). */
function ak_is_mededeling($vraag) {
  $ruw = trim((string)$vraag);
  if ($ruw === '' || strpos($ruw, '?') !== false || strpos($ruw, '¿') !== false) return false;
  $t = trim(ak_plat($ruw));
  $woorden = preg_split('/\s+/u', $t, -1, PREG_SPLIT_NO_EMPTY) ?: [];
  if (count($woorden) < 3) return false;
  $beginVraag = '~^(?:wat|wie|waar|wanneer|waarom|hoe|hoeveel|welk\w*|kan|kun|mag|moet|is|zijn|heb|heeft|hebben|doet|doen|werkt|werken|kost|kosten|komt|komen|zit|zitten|blijf|krijg|geef|toon|stuur|laat|vertel|leg|what|who|where|when|why|how|which|can|could|may|must|should|do|does|did|are|was|were|will|would|have|has|tell|show|send|give|explain|que|quoi|qui|ou|quand|pourquoi|comment|combien|quel\w*|est|sont|peux|puis|peut|pouvez|faut|dois|avez|as|y a|montre|envoie|donne|explique|quien|donde|cuando|por que|como|cuanto\w*|cual\w*|es|son|puede\w*|puedo|hay|tiene\w*|muestra|envia|dame|explica|je|nini|nani|wapi|lini|kwa nini|vipi|gani|ngapi|kuna|naweza|unaweza|tunaweza|onyesha|tuma|nieleze)\b~u';
  if (preg_match($beginVraag, $t)) return false;
  $vraagOfVerzoek = '~\b(?:vraag|question|pregunta|swali|kost\w*|prijs|prijzen|cost\w*|price\w*|prix|precio\w*|bei|gharama|help\w*|hulp|aide\w*|ayuda\w*|msaada|wil|want|veux|quiero|nataka|hoeveel|wanneer|waarom|welke|when|where|why|how|which|quand|comment|combien|cuando|como|cuanto|lini|vipi|ngapi|gani)\b~u';
  if (preg_match($vraagOfVerzoek, $t)) return false;
  // Klacht, probleem, geld, betalen, diefstal, oplichting, ruzie, letsel, defect of ontkenning -> altijd gewone weg
  $klachtOfRisico = '~\b(?:'
    . 'geld|betaal\w*|betal\w*|vergoeding|loon|salaris|borg|aanbetaling|voorschot|vooraf|schuld|lening|momo|mpesa|m pesa|orange money|wave|contant|rekening|john|'
    . 'money|paid|pay\w*|fee|salary|wage\w*|deposit|advance|upfront|debt|loan|cash|account|'
    . 'argent|paye\w*|payer|paiement|indemnite|salaire|caution|acompte|avance|dette|pret|especes|compte|'
    . 'dinero|paga\w*|pago|tarifa|salario|sueldo|fianza|deposito|adelanto|adelantado|deuda|prestamo|efectivo|cuenta|'
    . 'pesa|fedha|lipa|kulipa|malipo|mshahara|amana|mkopo|deni|taslimu|'
    . 'gestolen|dief\w*|steel\w*|stelen|oplicht\w*|bedrog\w*|nep|fraude|kwijt|verdwenen|'
    . 'stolen|steal\w*|thief|theft|rob\w*|scam\w*|fraud\w*|fake|cheat\w*|trick\w*|missing|lost|'
    . 'vole\w*|voler|voleur|arnaqu\w*|escroqu\w*|disparu|perdu|'
    . 'robado|robar|ladron|estaf\w*|engan\w*|desaparec\w*|perdido|'
    . 'imeibiwa|wizi|mwizi|kuiba|tapeli|utapeli|laghai|udanganyifu|bandia|imepotea|potea|'
    . 'ruzie|vecht\w*|geslagen|slaan|bedreig\w*|scheld\w*|boos|klacht\w*|proble\w*|fout|verkeerd|slecht|weiger\w*|'
    . 'fight\w*|argu\w*|hit|beat\w*|threat\w*|angry|complain\w*|issue\w*|wrong|bad|refus\w*|disput\w*|'
    . 'bagarre|frapp\w*|menac\w*|colere|plainte\w*|erreur|mauvais\w*|'
    . 'pelea\w*|golpe\w*|amenaz\w*|enojad\w*|enfadad\w*|queja\w*|error|malo|mala|rechaz\w*|'
    . 'ugomvi|pigana|piga|tishio|hasira|malalamiko|tatizo|matatizo|shida|kosa|mbaya|kataa|'
    . 'letsel|gewond|wond|pijn|brandwond|bloed|ziek|schok|tinteling|rook|vuur|brand|vonk|heet|verbrand|'
    . 'hurt|injur\w*|wound|pain|burn\w*|bleed\w*|blood|sick|ill|shock|tingl\w*|smoke|fire|spark\w*|hot|'
    . 'blesse\w*|blessure|douleur|brul\w*|sang|malade|choc|fumee|feu|etincelle|chaud|'
    . 'herid\w*|lesion\w*|dolor|quem\w*|sangre|enferm\w*|descarga|humo|fuego|chispa|caliente|'
    . 'jeraha|umiza|maumivu|ungua|damu|mgonjwa|mshtuko|moshi|moto|cheche|'
    . 'kapot|stuk|defect|beschadigd|gebroken|barst|lek\w*|stopt\w*|gestopt|uitgevallen|storing|'
    . 'broken|broke|damage\w*|crack\w*|leak\w*|stop\w*|dead|fault\w*|fail\w*|'
    . 'casse\w*|panne|abime\w*|fissur\w*|fuite|arrete\w*|'
    . 'roto|rota|danad\w*|averiad\w*|fuga|paro|dejo|'
    . 'haribik\w*|imeharibika|vunjik\w*|imevunjika|pasuk\w*|vuja|imesimama|kuharibika|'
    . 'te weinig|te laat|too little|too late|trop peu|trop tard|poco|tarde|kidogo|chelewa|'
    . 'niet|geen|nooit|niks|niets|zonder|not|no|never|nothing|without|cannot|cant|wont|dont|didnt|doesnt|isnt|arent|wasnt|'
    . 'ne|pas|jamais|rien|sans|aucun\w*|nunca|nada|sin|ningun\w*|hapana|hakuna|kamwe|bila|si|sio|haifanyi|haiwaki|haipashi|sijapata|sijalipwa|sikupata'
    . ')\b~u';
  if (preg_match($klachtOfRisico, $t)) return false;
  // Omgedraaid: alleen true als we zeker weten dat het een onschuldige mededeling is
  $onschuldig = '~\b(?:'
    . '(?:ik|we|wij|mijn|ons)\b.*\b(?:nam|bracht|keek|bekeek|las|gelezen|bekeken|getest|geprobeerd|gemeten|gecontroleerd|gelukt|geslaagd)|'
    . '(?:alles|het)\b.*\b(?:werkt goed|gaat goed|is gelukt|prima)|'
    . '(?:i|we|my|our)\b.*\b(?:took|brought|went|checked|tested|watched|read|saw|visited|tried|finished)|'
    . '(?:everything|it)\b.*\b(?:works well|is fine|is good|worked)|'
    . '(?:j ai|je suis|nous avons|mon|ma)\b.*\b(?:pris|emmene|apporte|verifie|teste|regarde|lu|vu|visite|essaye|fini)|'
    . '(?:tout|ca)\b.*\b(?:marche bien|va bien)|'
    . '(?:lleve|fui|he|hemos|mi|vi|lei|probe|revise|mire|termine)\b.*\b(?:taller|electricista|video|texto|bien|voltaje|bateria|prueba)|'
    . '(?:todo)\b.*\b(?:funciona bien|va bien|esta bien)|'
    . '(?:nilipeleka|nimepeleka|nilienda|niliona|nilisoma|nilijaribu|nilikagua|tulijaribu|tumeona)\b|'
    . '(?:kila kitu|inafanya kazi)\b.*\b(?:vizuri|sawa)'
    . ')\b~u';
  return preg_match($onschuldig, $t) === 1;
}

