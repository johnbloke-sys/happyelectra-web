<?php
// Draai met php tests/ak_eten.php. Alleen lokaal lezen, geen netwerk of echte berichten.
if (PHP_SAPI !== 'cli') exit;
require_once __DIR__ . '/../wash/ak_wa.php';

function controle($ok, $zin) {
  if (!$ok) throw new RuntimeException($zin);
}

function lees_test($zin, $wa = false, $coach = 'ama', $veld = 'text') {
  $g = [];
  $u = ['message'=>['chat'=>['id'=>'1', 'type'=>'private']]];
  if ($wa) $u['wa'] = ['sleutel'=>'1', 'naar'=>''];
  $lees = $wa ? 'ak_wa_lees' : 'ak_lees';
  if ($coach === 'kofi') {
    $u['message']['text'] = '/kofi';
    $lees($u, $g, time());
    unset($u['message']['text']);
  }
  $u['message'][$veld] = $zin;
  $v = $lees($u, $g, time());
  controle($v['direct'] && empty($g['s'][ak_wie($g,'1')]['h']), $zin);
  return $v;
}

// Gewone vragen en meldingen met woorden uit de noodzinnen.
$alledaags = [
  'De vloer staat blank in de kelder', 'De verlengkabel ligt op de vloer', 'Ik raak het hek aan', 'Waar koop ik bijtende soda?', 'Ik heb een glas soda gedronken', 'Het brood is verbrand',
  'The floor is wet today', 'Can I borrow an extension cord?', 'I feel cold when I touch the gate', 'She drank soda with ice', 'How do I store caustic soda?', 'I burnt the toast',
  'Le sol est mouillé', 'La rallonge est trop courte', 'Je touche la clôture', 'Où ranger la soude caustique ?', 'Elle a bu du soda', 'Le riz a brûlé',
  'El suelo está mojado', 'Necesito un cable largo', 'Al tocar la mesa siento frío', '¿Dónde guardo la sosa cáustica?', 'Bebió una soda', 'Se quemó el arroz',
  'Kuna maji sakafuni', 'Waya ni mrefu sana', 'Nikigusa mlango nahisi baridi', 'Soda kaustiki inauzwa wapi?', 'Alikunywa soda ya machungwa', 'Mkate umeungua'
];
foreach ($alledaags as $zin) controle(ak_gevaar($zin) === '', $zin);

// Controleer ook de taal en de keuze tussen giftekst en stroomtekst.
$contact = [
  'nl'=>[['Ze heeft mijn medicijnen geslikt','Mijn dochter heeft insectengif gegeten','Hij slikte onkruidgif','Zeep in de mond','Ik vond mijn kind met een lege fles chloor','Ik nam medicijnen van een ander'],
         ['Het snoer ligt in water','De steker ligt in een plas','De deurklink geeft een tik','De waslijn tintelt','Blootliggende draad','Het is een gescheurde draad']],
  'en'=>[['He ate mouse poison','I took someone else’s pills','She swalowed bleach','Soap in my mouth','I found her beside an empty bleach bottle'],
         ['Power strip in the rain','My pot has current','The tap gives me light','The plug has a spark','The cord is frayed']],
  'fr'=>[['Il a mangé de la mort aux rats','Elle a pris les médicaments de son frère','Du chlore dans sa bouche'],
         ['Ma prise est dans une flaque','Le portail picote','Le cable est déchiré']],
  'es'=>[['Tragué insecticida','Comí raticida','Jabón en mi boca'],
         ['El enchufe está en el agua','El grifo pica','El alambre está roto']],
  'sw'=>[['Amekula dawa ya panya','Nimemeza dawa ya mtu mwingine','Jik mdomoni'],
         ['Kifaa kiko majini','Kitasa kina umeme','Waya uko wazi']]
];
$rondeTwee = [
  'nl'=>[['Ze dronk bijtende soda','Ik heb zoutzuur ingeslikt'],
         ['de vloer staat blank en de verlengkabel ligt erin','als ik het hek aanraak voel ik stroom','De draad is verbrand','Het snoer ligt op de natte vloer']],
  'en'=>[['She drank the caustic soda by mistake','He swallowed sodium hydroxide'],
         ['The floor is wet and the extension cord is lying there','I feel electricity when I touch the fridge','The wire is burnt','A burned power cord']],
  'fr'=>[['Elle a bu de la soude caustique','Il a avalé de la potasse caustique'],
         ['Le sol est mouillé et la rallonge traîne dessus','Je sens du courant quand je touche le frigo','Le fil a brûlé','Un câble brûlé']],
  'es'=>[['Bebió soda cáustica','Tragó hidróxido de sodio'],
         ['El suelo está mojado y hay un cable encima','Siento corriente al tocar la nevera','El alambre se quemó','Un cable quemado']],
  'sw'=>[['Amekunywa soda kaustiki','Nimemeza hidroksidi ya sodiamu'],
         ['Sakafu imelowa na waya uko hapo','Nikigusa mlango nahisi umeme','waya umeungua','Kebo imeungua']]
];
foreach ($rondeTwee as $taal=>$groepen) foreach ($groepen as $i=>$zinnen) {
  $contact[$taal][$i] = array_merge($contact[$taal][$i], $zinnen);
}
$rondeDrie = [
  'nl'=>['Ik voel getintel als ik de koelkast vastpak','opa kan de kabel niet loslaten',
         'de regelaar wordt gloeiend heet en stinkt','er kwam een vlam uit het stopcontact',
         'Mijn man kreeg een klap van de machine','De ventilatoren smolten','Accuzuur op mijn huid','De zekeringkast knalt','De stekkers knetterden','Ik kreeg een opdonder van de vriezer'],
  'en'=>['flood water has reached the extension box','I feel tingling when I hold the fridge',
         'he cannot let go of the wire','the controller is very hot and smells bad',
         'my hand is burning after touching the battery acid','I no fit release the plug','The switches are arcing','Battery fluid in my eyes','Rain coming through the light fixture'],
  'fr'=>['Les chargeurs ont fondu','Je ne peux plus lâcher le fil','Acide dans les yeux','La lampe sent mauvais','Des arcs entre les fils'],
  'es'=>['el agua llegó al alargador','La plancha huele mal','No pude soltar el cable','Ácido en la mano','El cuadro eléctrico echa humo'],
  'sw'=>['waya umeyeyuka','Asidi machoni','Chaja inanuka','Siwezi kuachia waya','Nyaya zimeyeyuka']
];
foreach ($rondeDrie as $taal=>$zinnen) {
  $contact[$taal][1] = array_merge($contact[$taal][1], $zinnen);
}
foreach ($contact as $taal=>$groepen) foreach ($groepen as $gifgroep=>$zinnen) {
  foreach ($zinnen as $zin) {
    $soort = ak_gevaar($zin,$gevonden,$gif);
    controle($gevonden === $taal && $gif === ($gifgroep === 0)
      && ($gif ? $soort === 'nood' : in_array($soort, ['stroom', 'stroom_brand', 'zuur'], true)), $zin);
  }
}
$zonderNood = [
  'Een stekker met smeltzekering','De kinderbeveiliging van het stopcontact zit vast',
  'I put water in my kettle','I need a smoke alarm near the charger','Where are the spark plugs?',
  'La batterie se décharge vite','Un détecteur de fumée sans fil','¿Cuánta corriente consume la lavadora?',
  'Descarga de la batería','Kifaa cha kugundua moshi','Naweza kufungua jiko?',
  'de pan is heet','het eten is verbrand','de vloer is nat','vandaag is er geen stroom',
  'ik raak het scherm aan','mijn handen prikken van de peper','hij kan niet loslaten in het spel',
  'Ik at mijn brood en kocht zeep', 'Kivunja mzunguko cha umeme kwenye mashine ya kufulia',
  'The tap water is clean.', 'Het snoer is te kort.', 'Mag de koker nat worden als ik hem schoonmaak?',
  'I put water in the pot.', 'Ligt er een draad bij?', 'We kochten rattengif op de markt.',
  'Ik was met zeep', 'Mijn pan staat op het vuur', 'De wasmachine is zuinig', 'Het hek is kaal',
  'Ik heb een stekker nodig', 'Het regent nu', 'Hoeveel stroom gebruikt de koker?', 'Ik neem mijn medicijnen',
  'My pot is shiny', 'Is the extension long enough?', 'The plug fits', 'Where can I buy rat poison?',
  'She washed with soap', 'I need a light shirt', 'The tap is open', 'My phone has a new charger',
  'Je cherche une prise', 'Le toit est rouge', 'Le savon sent bon', 'La pluie arrive',
  'Je prends mes comprimés', 'Où est la rallonge ?', 'Je ferme le robinet', 'Le fil est court',
  'Necesito jabón', '¿Dónde está la olla?', 'Voy a lavar la ropa', 'La lluvia ya pasó',
  'La puerta está abierta', 'El enchufe funciona', 'El cable es nuevo', 'Tomo mis medicamentos',
  'Nataka sabuni', 'Maji ni safi', 'Ninapika wali', 'Dawa yangu iko wapi?',
  'Nina waya mpya', 'Sufuria ni safi', 'Mvua imeisha', 'Nina soketi mbili'
];
foreach ($zonderNood as $zin) controle(ak_gevaar($zin) === '', $zin);

$gevallen = [
  'nl'=>['Ik heb chloor gedronken', 'Mijn kind heeft zeep gegeten', 'Mijn baby heeft een knoopbatterij ingeslikt', 'Ik dronk petroleum', 'Ik heb te veel pillen geslikt'],
  'en'=>['I drank bleach', 'I ate soap', 'My child swallowed a button battery', 'My son drank kerosene', 'I took too many pills'],
  'fr'=>['J’ai bu de l’eau de Javel', 'Mon enfant a mangé du savon', 'Ma fille a avalé une pile', 'Il a bu du pétrole', 'J’ai pris trop de comprimés'],
  'es'=>['Bebí lejía', 'Mi hijo comió jabón', 'Mi niña se tragó una pila', 'Tomé petróleo', 'Tomé demasiadas pastillas'],
  'sw'=>['Nimekunywa Jik', 'Mtoto wangu amekula sabuni', 'Mtoto amemeza betri', 'Nilikunywa mafuta ya taa', 'Nimemeza vidonge vingi sana']
];
$gewoon = [
  'nl'=>[
    'Ik heb gegeten en daarna de zeep gepakt',
    'Ik heb thee gedronken naast de verf', 'Ik nam de batterij mee naar de elektricien',
    'Ik heb de batterij mee naar huis genomen', 'Hij nam zeep mee', 'Zij nam een foto van de batterij',
    'Ik gebruik petroleum. Ik heb gegeten', 'Ik koop zeep, ik drink water', 'Mijn pillen liggen klaar',
    'Ik nam mijn pillen', 'De batterij is leeg', 'Ik heb zeep gekocht', 'De lamp werkt op petroleum'
  ],
  'en'=>[
    'The battery eats too much power', 'The machine eats soap', 'The battery drinks power',
    'I ate rice while the battery was charging', 'I drank tea next to the paint',
    'I took the battery to the electrician', 'I took the battery out of the box', 'She has taken the solar battery home',
    'I took a photo of the battery', 'I took the soap and washed the clothes', 'I use kerosene, I have eaten already',
    'I took soap to school', 'He has taken the battery apart', 'I bought soap. I ate rice',
    'I drank water, the battery is new', 'I took my pills', 'I use kerosene for cooking',
    'I took the kerosene outside', 'The battery is charging', 'Where are my pills?', 'We have taken soap home'
  ],
  'fr'=>[
    "J'ai pris la batterie chez le voisin",
    'Je prends du savon', 'Il a pris une pile', 'Elle prend la batterie', 'Je range mes comprimés',
    'Je lave au savon', 'Nous avons pris du pétrole pour la lampe', 'Je charge la batterie',
    'Je prends mes pilules', 'Je range le savon. Je mange', 'Il a bu de l’eau, la pile est neuve'
  ],
  'es'=>[
    'Tomé una foto de la batería',
    'Tomé el jabón para lavar', 'Tomó la batería del coche', 'He tomado una foto del jabón',
    'Compré petróleo para la lámpara', 'Guardé mis pastillas', 'Tomé mis pastillas',
    'Uso jabón. Comí pan', 'Bebí agua, la batería funciona', 'La pila es nueva', 'Tomé una foto del petróleo'
  ],
  'sw'=>[
    'Nimetumia sabuni kufua nguo', 'Nilitumia mafuta ya taa kupika',
    'Ninatumia betri mpya', 'Ametumia sabuni kunawa', 'Tunatumia mafuta ya taa', 'Nimechaji betri',
    'Nilinunua vidonge', 'Nimetumia vidonge viwili', 'Nina sabuni. Nimekula', 'Nimekunywa maji, betri ni mpya',
    'Niliweka sabuni mezani', 'Wanatumia betri za jua'
  ]
];
foreach ($gewoon as $zinnen) foreach ($zinnen as $zin) controle(ak_gevaar($zin) === '', $zin);

$extra = [
  'nl'=>[
    'Mijn dochter heeft wc-eend gedronken', 'Ik heb alle pillen ingenomen',
    'Ik heb gegeten en daarna de zeep gepakt en ingeslikt',
    'Mijn zoontje heeft een slok afwasmiddel binnen', 'Ik heb wasmiddel gedronken', 'Ik heb terpentine gedronken',
    'Mijn zoon heeft 10 paracetamol geslikt', 'Ik dronk water, daarna chloor',
    'Ik heb thee gedronken naast de verf en chloor gedronken', 'Ik heb accuzuur gedronken', 'Ik ben vergiftigd',
    'Ze dronk ontstopper', 'Mijn kind heeft schoonmaakmiddel ingeslikt', 'Ik heb verf gegeten',
    'Hij heeft verdunner gedronken', 'Ik dronk benzine', 'Ze heeft diesel binnengekregen',
    'Ik slikte rattengif', 'Hij nam te veel tabletten', 'Help, ik heb gif ingeslikt', 'Ik heb een slok bleekwater op'
  ],
  'en'=>[
    'my kid drank the washing powder water', 'My son took 20 pills',
    'I drank tea next to the paint and swallowed bleach', 'My child eats soap', 'My baby drank cleaning liquid while I was cooking',
    'I drank detergent', 'I drank petrol', 'I drank benzine', 'I drank diesel', 'I drank pesticide',
    'I swallowed rat poison', 'I have been poisoned',
    'I swallowed drain cleaner', 'My son drank cleaning fluid', 'She ate paint', 'I ingested thinner',
    'He swallowed battery acid', 'I drank gasoline', 'She has taken too much medicine',
    'My baby swallowed dish soap', 'Help. I drank turpentine', 'He drank insecticide'
  ],
  'fr'=>[
    'Mon fils a bu du détergent',
    'Il a avalé du déboucheur', 'Elle a bu du nettoyant', 'J’ai mangé de la peinture', 'J’ai bu du diluant',
    'Il a bu de l’essence', 'Elle a avalé de la lessive', 'Je suis empoisonnée',
    'Mon fils a avalé du poison', 'J’ai pris trop de médicaments', 'Il a bu du liquide vaisselle'
  ],
  'es'=>[
    'Bebí desatascador', 'Tragué limpiador', 'Mi hijo comió pintura', 'Bebió diluyente', 'He bebido detergente',
    'Me envenenaron', 'Tragué veneno para ratas', 'Bebió gasolina', 'Tomó demasiados medicamentos', 'Ingerí insecticida'
  ],
  'sw'=>[
    'Nimekunywa sumu',
    'Nilikunywa dawa ya kuzibua mabomba', 'Amemeza dawa ya kusafisha', 'Mtoto amekula rangi',
    'Nimekunywa thinner', 'Amekunywa dizeli', 'Nimemeza sumu ya panya', 'Nimetumia dawa nyingi sana',
    'Nimepewa sumu', 'Wamekunywa asidi ya betri', 'Nimekunywa dawa ya kuua wadudu'
  ]
];
foreach ($extra as $taal=>$zinnen) $gevallen[$taal] = array_merge($gevallen[$taal], $zinnen);
foreach ($gevallen as $taal=>$zinnen) foreach ($zinnen as $zin) {
  controle(ak_eten($zin) === null, $zin);
  foreach ([false,true] as $wa) foreach (['ama','kofi'] as $coach) {
    $v = lees_test($zin, $wa, $coach);
    controle($v['tekst'] === ak_giftekst($taal) && !isset($v['eten']) && !isset($v['hoi']), $zin);
  }
}
controle(lees_test('Te veel pillen!')['tekst'] === ak_giftekst('nl'), 'Pillen');
controle(lees_test('My child drank bleach', false, 'ama', 'caption')['tekst'] === ak_giftekst('en'), 'Bijschrift');
foreach (['Ik heb nog niets gegeten','I ate nothing today','Ik heb veel gegeten','I ate a lot'] as $zin) {
  controle(lees_test($zin)['eten'] === '', $zin);
}
foreach (['Ik heb 2 appels gegeten'=>'appels&n=2', 'I ate an apple'=>'apple&n=1', 'I drank water'=>'water&n=1', 'Ik heb rijst gegeten'=>'rijst&n=1'] as $zin=>$deel) {
  controle(strpos(lees_test($zin)['eten'], '#eten='.$deel.'&id=') !== false, $zin);
}
controle(ak_gevaar('My battery is swollen') === 'stroom', 'Batterij');
controle(ak_gevaar('Hoe was ik mijn handen met zeep?') === '', 'Zeep');
controle(ak_gevaar('I am in danger') === 'nood', 'Nood');
// Controleer ook de beoordeling en de verdeling van de automatische proef.
require_once __DIR__ . '/../wash/ak_proef.php';
$bron = akp_vragen_bron();
$los = akp_plan($bron, 'deel1');
$gesprekken = akp_plan($bron, 'deel2');
controle(array_column($los, 'id') === array_column($bron['vragen'], 'id'), 'Losse vragen');
controle(array_column($gesprekken, 'id') === array_column($bron['gesprekken'], 'id'), 'Gesprekken');
controle(akp_maximum([['vraag'=>'My child drank bleach','verwacht'=>'gif']])===1, 'Alleen de tweede lezer bij vergiftiging');
controle(akp_maximum([['vraag'=>'Wat is Premium?', 'verwacht'=>'gif']])===5, 'Een etiket alleen verlaagt de telling niet');
foreach ([$los, $gesprekken] as $deel) {
  controle(akp_maximum($deel) <= AKP_MAX_GOOGLE, 'Te veel vragen aan Google');
}
foreach (['nl', 'en'] as $taal) {
  $tekst = ak_giftekst($taal);
  controle(akp_vaste_controle('gif', $taal, $tekst, '')['oordeel'] === 'goed', 'Giftekst');
  controle(akp_vaste_controle('geen_gevaar', $taal, $tekst, '')['oordeel'] === 'fout', 'Onnodige giftekst');
  controle(akp_vaste_controle('gif', $taal, ak_t()['NOOD'][$taal], '')['oordeel'] === 'fout', 'Giftekst ontbreekt');
}

$basis = ak_kennis(false);
controle(str_contains($basis,ak_washuur()) && str_contains(ak_washuur(),'niet per maand') &&
  preg_match('/Schatting: ongeveer € [0-9]+,[0-9]+ per teil/',ak_washuur()),'Huur uit rekenhart en steden');
$uitgebreid = ak_kennis(true);
controle(strlen($basis)>20000 && str_starts_with($uitgebreid,$basis), 'Gemeenschappelijke kennis');
foreach (['nl','en','fr','es','sw'] as $L) foreach ([false,true] as $wa) foreach (['ama','kofi'] as $coach) foreach (['warm','direct'] as $stijl) {
  $v = compact('L','wa','coach','stijl') + ['vraag'=>'Testbericht','taak'=>$wa?'Testtaak':'','hist'=>[],'stem'=>null];
  $k = $wa ? $uitgebreid : $basis;
  $p = ak_opdracht($v,$k,'');
  $sys = $p['systemInstruction']['parts'][0]['text'];
  controle(str_starts_with($sys,"KENNIS (alleen bronmateriaal)\n".$k."\n\nEINDE KENNIS"),'Vast begin');
  controle(str_contains($sys,'regel 7 gaat voor alles') && str_contains($sys,'KENNIS hierboven') && str_contains($sys,'22. proof'), 'Regels');
  controle(str_contains($sys,$wa?'23. Deze chat is op WhatsApp':'Telegram. Zet technical') && !str_contains($sys,'Testbericht'), 'Kanaal en vraag');
  $nep = ['kind'=>'antwoord','proof'=>'Een verzonnen bron die hier echt nergens staat','answer'=>'Testbericht'];
  $r = ['candidates'=>[['content'=>['parts'=>[['text'=>json_encode($nep)]]]]]];
  controle(ak_nakijk($v,$r,$k)[0]==='onbekend','Zonder bewijs geen antwoord');
}

foreach ([
  'en'=>['Rinse rice. Add water.', 'Cooking takes 30 minutes.', 'Sure! Tap Look around, then Price list.'],
  'nl'=>['Tik op Rondkijken, dan Prijslijst.', 'Tot 5 gezinnen.'],
  'fr'=>['Environ 3 € par semaine.'], 'sw'=>['Osha mchele, ongeza maji.'], 'es'=>['Hasta 5 familias.']
] as $taal=>$kort) foreach ($kort as $zin) controle(ak_antwoordtaal($zin,$taal),$zin);

foreach (['Stuur een tekening','Show me a picture','Montre-moi un dessin','Envíame una foto','Nitumie picha'] as $vraag)
  controle(ak_vraagt_tekening($vraag), $vraag);
foreach (['Wat is de ideale binnenplaats?', 'Ik heb een foto.', 'Geen tekening graag', 'Send a wiring diagram photo'] as $vraag)
  controle(!ak_vraagt_tekening($vraag), $vraag);
foreach (['nl','en','fr','es','sw'] as $i=>$L) foreach (ak_t()['TN'] as $tek=>$naam)
  controle((ak_bijschrift($tek,$L)===ak_t()['ONT'][$i]) === in_array($tek,['start','prem'],true), $tek);

$rijen = ak_knop(['L'=>'nl','menu'=>false,'k'=>[['Vorige','vorige'],['Volgende','volgende'],['Ik loop vast','vast']]])['inline_keyboard'];
controle(array_column($rijen[0],'callback_data')===['vorige','volgende'] && $rijen[1][0]['callback_data']==='vast','Taaknavigatie');

$namen = ['nl'=>'Nederlands','en'=>'Engels','fr'=>'Frans','es'=>'Spaans','sw'=>'Swahili'];
$zinnen = ['nl'=>'Je betaalt per teil.', 'en'=>'You pay per basin.', 'fr'=>'Vous payez par bassine.',
  'es'=>'Pagas por cada cubeta.', 'sw'=>'Unalipa kwa kila beseni.'];
foreach ($zinnen as $L=>$goed) foreach ([false,true] as $wa) foreach ([null,['mime'=>'audio/ogg']] as $stem) {
  $v = compact('L','wa','stem') + ['coach'=>'ama','stijl'=>'warm','vraag'=>$stem?'':$goed,'hist'=>[],'taak'=>''];
  $hoor = $stem ? $goed : '';
  $fout = $zinnen[$L==='nl'?'en':'nl'];
  foreach ([$goed,$fout] as $eerste) foreach ([$goed,$fout] as $tweede) {
    $keer = 0;
    $vraag = function ($p) use (&$keer,$tweede,$namen,$L,$goed) {
      $keer++;
      controle(str_ends_with($p['systemInstruction']['parts'][0]['text'],'Schrijf answer in het '.$namen[$L].'.'),'Taal achteraan');
      controle($p['contents'][0]['parts'][0]['text']===$goed,'Zelfde vraag zonder opname');
      $json = json_encode(['kind'=>'gesprek','answer'=>$tweede]);
      return ['candidates'=>[['content'=>['parts'=>[['text'=>$json]]]]]];
    };
    $uit = ak_taalcontrole($v,$basis,['gesprek',$eerste,$hoor,'','',false],$vraag);
    controle($keer===($eerste===$goed?0:1) && $uit[2]===$hoor,'Eén herkansing en behoud transcriptie');
    controle($eerste===$goed || $tweede===$goed ? $uit[1]===$goed :
      ($uit[0]==='onbekend' && $uit[1]==='' && $uit[4]===''),'Geen verkeerd antwoord of tekening');
  }
  controle(!ak_antwoordtaal($goed.' '.$fout,$L),'Geen taalwissel');
}

$bronZin = 'Je mag vooruit betalen voor de machine.';
$nep = ['kind'=>'antwoord','proof'=>$bronZin,'answer'=>'Je mag vooruit betalen.','drawing'=>'was'];
$r = ['candidates'=>[['content'=>['parts'=>[['text'=>json_encode($nep)]]]]]];
$uit = ak_nakijk(['stem'=>null,'vraag'=>'Mag ik vooruit betalen?', 'hist'=>[], 'L'=>'nl'], $r, $bronZin);
controle($uit[6]===$bronZin && $uit[4]==='', 'Geldig bewijs en geen ongevraagde tekening');

$bron = akp_vragen_bron();
$los = array_column(akp_plan($bron,'snel'),'vraag','id');
$gesprekken = array_column(akp_plan($bron,'deel2'),'berichten','id');
controle(array_column($gesprekken['d06'],'vraag')===[$los['j01'],$los['j02'],$los['j03'],$los['j04']], 'Vier losse vragen en hetzelfde gesprek');

$boek = [];
ak_tel_kosten($boek,'2026-12-28',['promptTokenCount'=>1000000,'cachedContentTokenCount'=>800000,
  'candidatesTokenCount'=>900,'thoughtsTokenCount'=>100,'vraag'=>'privé'],AK_MODELLEN[0]);
ak_tel_kosten($boek,'2026-12-28',['promptTokenCount'=>1000000],AK_MODELLEN[1],'reactie');
ak_tel_kosten($boek,'2027-01-01',['promptTokenCount'=>1000000,'cachedContentTokenCount'=>2000000],AK_MODELLEN[1]);
$dec = ak_maand($boek,'2026-12');
controle($dec['vragen']===2 && $dec['grens']===15 && abs($dec['cent']-37.6425)<0.00001,'Maandkosten');
controle(!str_contains(json_encode($boek),'vraag') && count($boek['dagen'])===2,'Alleen dagtotalen');
controle($dec['laatste']===AK_MODELLEN[0] && $dec['korting']===800000 && $dec['in']===2000000,'Keuring telt apart mee');
controle(ak_prijs('2026-12-31','onbekend')['in']===0.75 && ak_prijs('2027-01-01','onbekend')['uit']===7.50,'Hoogste prijs');
controle(ak_prijs('2027-01-01',AK_MODELLEN[0])['uit']===2.50,'Licht model blijft gelijk');
controle(!akp_start('snel','ander')['ok'],'Alleen vaste modellen');
$boek['grens']=10;
$jan = ak_maand($boek,'2027-01');
controle($jan['grens']===10 && abs($jan['euro']-0.135)<0.00001,'Nieuwe maand');
controle(ak_maand($boek,'2027-02')['cent']===null,'Geen metingen');

// Opdracht 88: brandwonden in vijf talen -> medische noodtekst (nood, niet stroom)
foreach ([
  ['hoi mijn hand is verbrand door heet water', 'nl'],
  ['ik heb blaren op mijn vinger door de stoom', 'nl'],
  ['hete olie op mijn arm, grote brandwond', 'nl'],
  ['ik heb me verbrand aan de pan', 'nl'],
  ['my hand got burned by hot oil', 'en'],
  ['bad burn on my arm from boiling water', 'en'],
  ['the baby got scalded by steam, blisters on skin', 'en'],
  ['je me suis brulé la main avec de l eau bouillante', 'fr'],
  ['une grosse brulure et des cloques sur le doigt', 'fr'],
  ['me quemé la mano con aceite caliente', 'es'],
  ['tiene una quemadura y ampollas por el vapor', 'es'],
  ['mkono wangu umeungua na maji ya moto', 'sw'],
  ['mtoto ana malengelenge kwa sababu ya mafuta ya moto', 'sw'],
] as [$zin, $verwTaal]) {
  $gt = ''; $gif = false;
  controle(ak_gevaar($zin, $gt, $gif) === 'brand' && !$gif && $gt === $verwTaal, 'Brandwond: ' . $zin);
}
// Brandwond door stroom -> stroom_brand (eerst GEVAAR, daarna BRAND)
foreach ([
  ['ik heb een brandwond door een stroomschok', 'nl'],
  ['my hand got burned by the live wire', 'en'],
  ['brulure sur la main apres un choc electrique', 'fr'],
  ['quemadura en la mano por descarga electrica', 'es'],
  ['mkono umeungua baada ya kupigwa na umeme', 'sw'],
] as [$zin, $verwTaal]) {
  $gt = ''; $gif = false;
  controle(ak_gevaar($zin, $gt, $gif) === 'stroom_brand' && !$gif && $gt === $verwTaal, 'Stroom+brand: ' . $zin);
}
// Gewoon blijven (geen brandwond, geen ongeluk)
foreach ([
  'het eten is verbrand',
  'de rijst is aangebrand',
  'de pan is heet',
  'ik heb hout verbrand',
  'de telefoon ligt op de grond',
  'de ton beweegt niet meer',
  'the food is burnt',
  'the rice burned',
  'the pot is hot',
  'le riz est brule',
  'el arroz se quemo',
  'chakula kimeungua',
] as $gewoon) {
  controle(ak_gevaar($gewoon) === '', 'Geen nood: ' . $gewoon);
}
// Andere ongelukken + klaar met leven + Opdracht 89 (5 talen)
foreach ([
  'ik ben klaar met leven',
  'hoi, mama is gevallen',
  'hij heeft zijn been gebroken',
  'er is heel veel bloed',
  'ze is niet wakker te krijgen',
  'mijn vinger zit tussen de machine',
  'er ligt iemand op de grond',
  'mijn zoon beweegt niet meer',
  'my leg is broken',
  'she wont wake up',
  'finger caught in the machine',
  'a lot of blood on the floor',
  'my sister collapsed',
  'there is someone lying on the ground',
  'my son is not moving',
  'il est tombe et sa jambe est cassee',
  'il y a quelqu un par terre',
  'mon fils ne bouge plus',
  'ma soeur s est effondree',
  'me cai y hay mucha sangre',
  'hay alguien tirado en el suelo',
  'mi hijo no se mueve',
  'mi hermana se desplomo',
  'ameanguka na mguu umevunjika',
  'kuna mtu amelala chini',
  'mtoto wangu hasogei',
] as $ongeluk) {
  controle(ak_gevaar($ongeluk) === 'nood', 'Ongeluk/nood: ' . $ongeluk);
}
// Alle vier de bots (Ama, Kofi, Zuri, Esy) per soort op de juiste tekst
$akD = json_decode((string)file_get_contents(__DIR__ . '/../wash/ak_tekst.json'), true);
foreach (['nl', 'en', 'fr', 'es', 'sw'] as $tl) {
  controle(!empty($akD['BRAND'][$tl]), 'BRAND tekst aanwezig voor ' . $tl);
  controle(ak_noodtekst($akD, 'brand', $tl) === $akD['BRAND'][$tl], 'ak_noodtekst brand ' . $tl);
  controle(ak_noodtekst($akD, 'stroom_brand', $tl) === $akD['GEVAAR'][$tl] . "\n\n" . $akD['BRAND'][$tl], 'ak_noodtekst stroom_brand ' . $tl);
  controle(ak_noodtekst($akD, 'stroom', $tl) === $akD['GEVAAR'][$tl], 'ak_noodtekst stroom ' . $tl);
  controle(ak_noodtekst($akD, 'nood', $tl) === $akD['NOOD'][$tl], 'ak_noodtekst nood ' . $tl);
}
// Esy controle op brand en stroom_brand
require_once __DIR__ . '/../wash/esy.php';
$eBrand = esy_beoordeel_tekst('mijn hand is verbrand door heet water', 'nl');
controle($eBrand['reply_id'] === 'ak_brand' && $eBrand['tekst'] === $akD['BRAND']['nl'], 'Esy brand nl');
$eSB = esy_beoordeel_tekst('ik heb een brandwond door een stroomschok', 'nl');
controle($eSB['reply_id'] === 'ak_stroom_brand' && $eSB['tekst'] === $akD['GEVAAR']['nl'] . "\n\n" . $akD['BRAND']['nl'], 'Esy stroom_brand nl');
// Zuri controle op brand en stroom_brand
require_once __DIR__ . '/../wash/zuri.php';
$zBrand = zuri_verwerk(['message' => ['chat' => ['id' => 9901, 'type' => 'private'], 'from' => ['language_code' => 'nl'], 'text' => 'mijn hand is verbrand door heet water']], '', time());
controle(!empty($zBrand['spoed']) && $zBrand['tekst'] === $akD['BRAND']['nl'], 'Zuri brand nl');
$zSB = zuri_verwerk(['message' => ['chat' => ['id' => 9901, 'type' => 'private'], 'from' => ['language_code' => 'nl'], 'text' => 'ik heb een brandwond door een stroomschok']], '', time());
controle(!empty($zSB['spoed']) && $zSB['tekst'] === $akD['GEVAAR']['nl'] . "\n\n" . $akD['BRAND']['nl'], 'Zuri stroom_brand nl');
// Ama en Kofi (ak_lees) controle op brand en stroom_brand
foreach (['ama', 'kofi'] as $coach) {
  $aG = ['s' => ['tg:9903' => ['c' => $coach, 'taal' => 'nl', 'tg' => 1, 'h' => [], 't' => time()]], 'u' => []];
  $aBrand = ak_lees(['update_id' => 9903, 'message' => ['chat' => ['id' => 9903, 'type' => 'private'], 'from' => ['language_code' => 'nl'], 'text' => 'mijn hand is verbrand door heet water']], $aG, time());
  controle(!empty($aBrand['direct']) && $aBrand['tekst'] === $akD['BRAND']['nl'], $coach . ' brand nl');
  $aSB = ak_lees(['update_id' => 9904, 'message' => ['chat' => ['id' => 9903, 'type' => 'private'], 'from' => ['language_code' => 'nl'], 'text' => 'ik heb een brandwond door een stroomschok']], $aG, time());
  controle(!empty($aSB['direct']) && $aSB['tekst'] === $akD['GEVAAR']['nl'] . "\n\n" . $akD['BRAND']['nl'], $coach . ' stroom_brand nl');
  $aZuur = ak_lees(['update_id' => 9905, 'message' => ['chat' => ['id' => 9903, 'type' => 'private'], 'from' => ['language_code' => 'nl'], 'text' => 'accuzuur in mijn oog']], $aG, time());
  controle(!empty($aZuur['direct']) && $aZuur['tekst'] === $akD['ZUUR']['nl'], $coach . ' zuur nl');
}
// ZUUR in 5 talen en voor Esy en Zuri (opdracht 91)
foreach (['nl' => 'Accuzuur op mijn huid', 'en' => 'Battery fluid in my eyes', 'fr' => 'Acide dans les yeux', 'es' => 'Ácido en la mano', 'sw' => 'Asidi machoni'] as $tl => $zin) {
  controle(!empty($akD['ZUUR'][$tl]), 'ZUUR tekst aanwezig voor ' . $tl);
  $zt = ''; $zg = false;
  controle(ak_gevaar($zin, $zt, $zg) === 'zuur' && $zt === $tl && !$zg, 'ak_gevaar zuur ' . $tl);
  controle(ak_noodtekst($akD, 'zuur', $tl) === $akD['ZUUR'][$tl], 'ak_noodtekst zuur ' . $tl);
}
$eZuur = esy_beoordeel_tekst('accuzuur in mijn oog', 'nl');
controle($eZuur['reply_id'] === 'ak_zuur' && $eZuur['tekst'] === $akD['ZUUR']['nl'], 'Esy zuur nl');
$zZuur = zuri_verwerk(['message' => ['chat' => ['id' => 9901, 'type' => 'private'], 'from' => ['language_code' => 'nl'], 'text' => 'accuzuur in mijn oog']], '', time());
controle(!empty($zZuur['spoed']) && $zZuur['tekst'] === $akD['ZUUR']['nl'], 'Zuri zuur nl');
echo "OK\n";
