/* Plaatjes van de pagina kraam/ (John 25-12-2026: meer beeld, een eetdiagram in plaats van een taartdiagram, niet kinderachtig).
   Los bestand: een plaatje vervangen kan zonder iets aan de rekenpagina te veranderen. Geen gezichten, geen emoji, zelfde kleuren als de kraam.
     KP.kraam()                 grote tekening bovenaan          KP.tegel(naam)       klein plaatje op een tegel
     KP.bord(delen)             bord met eten, delen = [{naam,waarde,eten}]   KP.stip(eten)  hetzelfde eten als blokje voor de tabel
     KP.kommen(n,dagen)         n porties per week over de dagen KP.vier(leeg)        vier kommen, waarvan er een paar overblijven
     KP.balken([[naam,waarde,tekst,kleur]])   twee bedragen naast elkaar        KP.scene('poort'|'binnen')
   Regels in de tekening (tabblad 04.27, 24-12): snoer hoog langs de muur, bocht naar beneden voor het paneel, 1 meter tussen vuur en paneel. */
window.KP=(function(){
"use strict";
function g(x,y,s,t){return '<g transform="translate('+x+' '+y+') scale('+s+')">'+t+'</g>'}
function p(d,f){return '<path d="'+d+'" fill="'+f+'"/>'}
function lijn(d,k,w,x){return '<path d="'+d+'" fill="none" stroke="'+k+'" stroke-width="'+w+'" stroke-linecap="round" stroke-linejoin="round"'+(x||'')+'/>'}
function snoer(d,w){w=w||3.5;return lijn(d,'#fff6e3',w+3)+lijn(d,'#d9581e',w)}
/* ---------- losse dingen, linksboven op 0,0 ---------- */
var D={
koker:p('M2 9h36v24a6 6 0 0 1-6 6H8a6 6 0 0 1-6-6z','#fbfaf6')+p('M0 4h40v6H0zM16 0h8v4h-8z','#c0392b')+'<circle cx="20" cy="26" r="4" fill="#5a5f6e"/>', /* 40 x 39 */
paneel:'<path d="M.75.75h30v23h-30z" fill="#fbfaf6" stroke="#5a5f6e" stroke-width="1.500"/>'+p('M5.500 4.500h20.500v6H5.500z','#1b2350')+'<circle cx="10" cy="17" r="3.500" fill="#e0a019"/><circle cx="21.500" cy="17" r="3.500" fill="#e0a019"/>', /* 31 x 24 */
stalen:p('M3 6h38v18a6 6 0 0 1-6 6H9a6 6 0 0 1-6-6z','#aeb7c1')+p('M9 10h5v15H9z','#e3e8ed')+p('M0 2h44v5H0z','#8793a0'), /* 44 x 30 */
vuur:p('M7 29h34l-5 20H12z','#4a4f5c')+p('M15 34h18l-2 8H17z','#e8762c')+p('M2 5h44v14a9 9 0 0 1-9 9H11a9 9 0 0 1-9-9z','#2b303b')+p('M0 1h48v6H0z','#4b5261'), /* 48 x 49 */
bakpan:p('M2 14h40v6a7 7 0 0 1-7 7H9a7 7 0 0 1-7-7z','#2b303b')+p('M40 14h20v5H40z','#4b5261')+p('M6 9h32v6H6z','#e0a019')+'<circle cx="13" cy="9" r="4.500" fill="#b9701a"/><circle cx="23" cy="8" r="5" fill="#b9701a"/><circle cx="33" cy="9" r="4.500" fill="#b9701a"/>', /* 60 x 27 */
tafel:p('M0 0h60v5H0z','#f0cb8c')+p('M4 5h4v23H4zM52 5h4v23h-4z','#c9985a'), /* 60 x 28 */
parasol:p('M38 8h4v66h-4zM30 73h20v4H30z','#6d7480')+p('M0 22L40 0l40 22q-20 6-40 6T0 22z','#8fb0b8')+p('M40 0l14 27q-7 1-14 1t-14-1z','#a3c1c7'), /* 80 x 77 */
bordje:'<circle cx="20" cy="20" r="19" fill="#fbfaf6" stroke="#1b2350" stroke-width="2"/>',
lamp:p('M12 0a12 12 0 0 1 7 21.700V26H5v-4.300A12 12 0 0 1 12 0z','currentColor')+p('M6 28h12v3H6zM8 32.500h8v3H8z','#5a5f6e'), /* 24 x 36 */
telefoon:'<rect width="24" height="42" rx="4" fill="#1d2433"/><rect x="2.500" y="5" width="19" height="31" fill="#fbfaf6"/><circle cx="12" cy="39" r="1.500" fill="#fbfaf6"/><circle cx="12" cy="17" r="6.500" fill="#e0a019"/><path d="M6 28h12" stroke="#5a5f6e" stroke-width="2"/>'
};
/* kom van email: wit met een blauwe rand. eten = kleur van de inhoud, leeg = wat overblijft */
function kom(eten,leeg){return leeg?'<path d="M2 9h32c0 9-6 14-16 14S2 18 2 9z" fill="none" stroke="currentColor" stroke-width="2" stroke-dasharray="4 3"/>'
 :'<path d="M5 9q4-9 13-9t13 9z" fill="'+(eten||'#e0a019')+'"/><path d="M2 9h32c0 9-6 14-16 14S2 18 2 9z" fill="#fbfaf6" stroke="#5a5f6e" stroke-width="1"/><path d="M1 7.500h34v3H1z" fill="#1b2350"/>'} /* 36 x 23 */
function rook(x,y,h){h=h||13;return lijn('M'+x+' '+y+'c-5-5 5-'+(h*.6)+' 0-'+h,'#fff',2.6,' class="damp"')}
/* muur met open poort; b = breedte van het geheel */
function muur(b,h){return p('M0 0h'+b+'v'+h+'H0z','#f4dfb6')}

/* ---------- grote tekening ---------- */
function kraam(){return '<svg class="pl" viewBox="0 0 360 214" role="img" aria-label="Een eetkraam naast de open poort van een binnenplaats. Het verlengsnoer begint bij de poort, hangt hoog langs de muur en loopt naar een bedieningspaneel op de tafel. Daarop zijn twee rijstkokers aangesloten. Een pan op houtskool staat apart, een stuk verderop.">'
+muur(360,214)
+p('M176 58l22-20h70l22 20zM318 60l14-14h28v14z','#a8674a')+p('M58 30c10-16 34-16 42-2 14-2 22 14 12 24H40c-10-8-2-22 18-22z','#7d9b5a')
+p('M34 62h70v106H34z','#f0cf98')+p('M34 146h70v22H34z','#c99566')+p('M66 52h6v98h-6z','#7a5238')+lijn('M34 96q34 9 70 0','#7a5238',1.5)+p('M42 98h14v20H42zM80 98h16v16H80z','#fff')+p('M59 99h7v15h-7z','#5b8aa6')
+p('M0 60h28v108H0zM110 60h250v108H110z','#d6a273')+p('M0 56h28v7H0zM110 56h250v7H110z','#b97f55')+p('M26 50h10v118H26zM102 50h10v118h-10z','#b97f55')+p('M36 64l-22 8v104l22-8z','#3f6f73')+'<path d="M32 72l-14 5v88l14-5z" fill="none" stroke="#2c5357" stroke-width="2"/>'
+p('M0 168h360v46H0z','#b57f55')+p('M36 168h66l12 46H20z','#c69267')
+p('M233 34h5v150h-5z','#6d7480')+p('M222 182h27v6h-27z','#6d7480')
+'<path d="M102.500 104h9v13h-9z" fill="#fff" stroke="#5a5f6e"/>'+snoer('M107 104V82q0-7 7-7h28q7 0 7 7v46q0 9 6 9t6-9')+p('M118 71h3v8h-3zM134 71h3v8h-3z','#5a5f6e')
+p('M146 142h154v9H146z','#f0cb8c')+p('M146 151h154v3H146z','#c9985a')+p('M156 154h8v44h-8zM282 154h8v44h-8z','#c9985a')
+lijn('M190 139h52','#1d2433',2)+g(160,118,1,D.paneel)+g(193,103,.98,D.koker)+g(239,103,.98,D.koker)
+g(281,132,.44,kom('#fbfaf6'))+g(281,127,.44,kom('#fbfaf6'))+g(281,122,.44,kom('#e0a019'))
+g(308,146,.98,D.vuur)
+p('M150 58l85.500-31 85.500 31q-42 8-85.500 8t-85.500-8z','#8fb0b8')+p('M235.500 27l30 38q-15 1-30 1t-30-1z','#a3c1c7')
+rook(213,99,11)+rook(259,99,11)+rook(325,141)+rook(338,141)+'</svg>'}

/* ---------- twee kleine scenes: waar kook je? ---------- */
var SC={
poort:['Koken en verkopen bij de poort. Het snoer hangt hoog langs de muur.',
 p('M0 34h14v66H0zM56 34h144v66H56z','#d6a273')+p('M0 30h14v6H0zM56 30h144v6H56z','#b97f55')+p('M14 40h42v60H14z','#f0cf98')+p('M12 26h6v74h-6zM52 26h6v74h-6z','#b97f55')+p('M18 38l-12 5v62l12-5z','#3f6f73')+p('M0 100h200v24H0z','#b57f55')
 +'<path d="M51.500 60h7v10h-7z" fill="#fff" stroke="#5a5f6e"/>'+snoer('M55 60V50q0-5 5-5h20q5 0 5 5v24q0 6 4 6t4-6',2.4)+g(98,24,1.02,D.parasol)+g(92,86,1.25,D.tafel)+g(94,68,.74,D.paneel)+g(119,63,.58,D.koker)+g(144,63,.58,D.koker)],
binnen:['Koken op de binnenplaats, onder een afdak. Verkopen buiten, naast de poort. Het snoer blijft binnen.',
 p('M0 0h104v100H0z','#f0cf98')+p('M104 34h96v66h-96z','#d6a273')+p('M104 30h96v6h-96z','#b97f55')+p('M100 22h7v78h-7z','#b97f55')+p('M0 100h200v24H0z','#b57f55')+p('M0 100h104v24H0z','#c99566')
 +p('M4 30l92-12v7L4 37z','#a8674a')+p('M12 34h4v70h-4zM86 26h4v78h-4z','#7a5238')+'<path d="M10.500 52h7v10h-7z" fill="#fff" stroke="#5a5f6e"/>'+snoer('M14 52v-5q0-4 4-4h9q4 0 4 4v21',2.4)+g(22,86,1,D.tafel)+g(24,68,.74,D.paneel)+g(49,68,.46,D.koker)+g(66,68,.46,D.koker)
 +g(116,28,.96,D.parasol)+g(126,88,.98,D.tafel)+g(130,74,.42,D.stalen)+g(152,74,.42,D.stalen)+g(172,80,.34,kom())
 +lijn('M80 114h48','#1b2350',4)+lijn('M120 107l9 7-9 7','#1b2350',4)]};
function scene(n){return '<svg class="pl" viewBox="0 0 200 124" role="img" aria-label="'+SC[n][0]+'">'+muur(200,124)+SC[n][1]+'</svg>'}

/* ---------- tegels van 64 x 64: bij een antwoord of een regel ---------- */
var kruis=lijn('M8 56L56 8','#c0392b',4);
function geel(){return ' style="color:#e0a019"'} function grijs(){return ' style="color:#a9a18f"'}
function pannen(n){var P={1:[[13,20,.86]],2:[[4,24,.62],[33,24,.62]],3:[[18,8,.62],[4,33,.62],[33,33,.62]],4:[[4,9,.62],[33,9,.62],[4,35,.62],[33,35,.62]]}[n];return P.map(function(q){return g(q[0],q[1],q[2],D.stalen)}).join('')}
var T={
rijst:g(5,24,1.5,kom('#fbfaf6'))+lijn('M22 30l3-1M29 27l3 1M36 30l3-1M27 33l3-1M34 34l2-1M41 34l2-1','#b9a679',1.6),
soep:g(5,24,1.5,kom('#b5401f'))+'<circle cx="24" cy="33" r="2.500" fill="#e0a019"/><circle cx="33" cy="30" r="2.500" fill="#5d8a3a"/><circle cx="40" cy="34" r="2.500" fill="#e0a019"/>'+rook(27,20)+rook(38,20),
pap:g(5,24,1.5,kom('#c98f55'))+lijn('M44 32L56 10','#7a5238',4)+rook(24,20),
bakken:g(3,22,.98,D.bakpan)+lijn('M12 26v-6M22 24v-7M32 26v-6','#e8762c',2.4),
rooster:p('M8 34h48l-5 16H13z','#4a4f5c')+p('M14 38h36l-2 7H16z','#e8762c')+lijn('M6 32h52','#1d2433',3)+lijn('M14 24h36','#7a5238',3)+'<circle cx="22" cy="24" r="5" fill="#b9701a"/><circle cx="33" cy="24" r="5" fill="#b9701a"/><circle cx="44" cy="24" r="5" fill="#b9701a"/>'+p('M16 50h4v8h-4zM44 50h4v8h-4z','#4a4f5c'),
koker2:g(3,20,.7,D.koker)+g(33,20,.7,D.koker), koker1:g(10,11,1.08,D.koker),
lenen:p('M2 14l12-9 12 9v14H2z','#d6a273')+p('M0 15L14 3l14 12z','#a8674a')+p('M38 38l11-8 11 8v18H38z','#d6a273')+p('M36 40l13-11 13 11z','#a8674a')+g(23,16,.5,D.koker)+lijn('M12 36q0 14 16 14','#1b2350',3.5)+lijn('M22 43l7 7-7 7','#1b2350',3.5),
geen:'<g fill="none" stroke="#5a5f6e" stroke-width="2.500" stroke-dasharray="5 4"><path d="M12 22h40v25a7 7 0 0 1-7 7H19a7 7 0 0 1-7-7zM9 14h46v7H9z"/></g>',
schakelaar:g(6,10,1.3,D.koker)+'<circle cx="32" cy="44" r="9" fill="#1b2350"/>'+p('M29.500 38h5v8h-5z','#e0a019'),
heel:g(4,12,.8,D.koker)+lijn('M36 36q10 0 10 8t8 8','#1d2433',3)+p('M50 47h9v9h-9z','#1d2433')+lijn('M40 16l5 6 12-13','#1b8f6a',5),
paneel:g(9,13,1.48,D.paneel), stalen:pannen(1),
pan1:pannen(1),pan2:pannen(2),pan3:pannen(3),pan4:pannen(4),
poort:p('M4 14h12v42H4zM48 14h12v42H48z','#b97f55')+p('M16 20h32v36H16z','#f7ead0')+p('M16 20l14 5v36l-14-5z','#3f6f73')+p('M4 10h56v6H4z','#a8674a'),
buiten:p('M4 26L22 12l18 14v28H4z','#d6a273')+p('M2 27L22 10l20 17z','#a8674a')+p('M16 36h12v18H16z','#7a5238')+lijn('M36 46h22','#1b2350',4)+lijn('M51 39l8 7-8 7','#1b2350',4),
school:p('M6 26h52v30H6z','#d6a273')+p('M3 27L32 10l29 17z','#a8674a')+p('M27 40h10v16H27z','#7a5238')+p('M12 34h9v9h-9zM43 34h9v9h-9z','#5b8aa6'),
markt:g(0,8,.42,D.parasol)+g(30,8,.42,D.parasol)+g(2,38,.5,D.tafel)+g(33,38,.5,D.tafel)+g(8,30,.36,kom())+g(40,30,.36,kom('#b5401f')),
aan:'<g'+geel()+'>'+g(18,13,1.15,D.lamp)+'</g>'+lijn('M8 26H4M56 26h4M13 11l-3-3M51 11l3-3M32 7V3','#e0a019',3),
soms:'<g'+geel()+'>'+g(5,18,.9,D.lamp)+'</g><g'+grijs()+'>'+g(36,18,.9,D.lamp)+'</g>',
thuis:p('M10 30h44v26H10z','#d6a273')+p('M5 32L32 9l27 23z','#a8674a')+'<g'+geel()+'>'+g(24,32,.62,D.lamp)+'</g>',
uit:'<g'+grijs()+'>'+g(18,13,1.15,D.lamp)+'</g>'+kruis,
telefoon:g(18,8,1.14,D.telefoon),
ruilen:g(4,6,.8,D.paneel)+g(35,38,.8,D.paneel)+lijn('M38 14q14 0 14 14','#1b2350',3.5)+lijn('M45 23l7 7 7-7','#1b2350',3.5)+lijn('M26 50q-14 0-14-14','#1b2350',3.5)+lijn('M5 41l7-7 7 7','#1b2350',3.5),
terug:g(26,20,1.1,D.paneel)+lijn('M20 40H6','#1b2350',4)+lijn('M12 32l-8 8 8 8','#1b2350',4),
praten:p('M5 10h34a4 4 0 0 1 4 4v16a4 4 0 0 1-4 4H20l-9 9v-9H5a4 4 0 0 1-4-4V14a4 4 0 0 1 4-4z','#1b2350')+p('M28 28h31a4 4 0 0 1 4 4v14a4 4 0 0 1-4 4h-4v9l-9-9H28a4 4 0 0 1-4-4V32a4 4 0 0 1 4-4z','#e0a019')+lijn('M9 18h25M9 25h11','#fff',2.5)+lijn('M31 36h24M31 43h15','#1d2433',2.5),
hoog:p('M0 24h64v40H0z','#d6a273')+p('M0 18h64v7H0z','#b97f55')+snoer('M4 33h38q7 0 7 7v14',3.5)+p('M13 29h4v8h-4zM30 29h4v8h-4z','#5a5f6e'),
uitrollen:snoer('M4 42q10-16 20 0t20 0 16-4',3.5)+lijn('M22 10l7 8 14-15','#1b8f6a',5)+p('M2 38h6v9H2z','#1d2433'),
afstand:g(3,28,.62,D.paneel)+g(43,24,.42,D.vuur)+lijn('M6 54h52','#1b2350',3)+lijn('M10 50l-5 4 5 4M54 50l5 4-5 4','#1b2350',3)+'<text x="32" y="19" text-anchor="middle" font-size="14" font-weight="800" fill="#1b2350" font-family="inherit">1 m</text>',
regen:g(4,5,.88,p('M16 26a10 10 0 0 1 2-19 13 13 0 0 1 24-1 10 10 0 0 1 6 20z','#8793a0')+lijn('M18 32l-3 7M29 32l-3 7M40 32l-3 7M50 32l-3 7','#2a78d6',3)+g(17,42,.94,D.paneel)+lijn('M12 62L52 40','#c0392b',4))
};
function tegel(n){return '<svg class="tg" viewBox="0 0 64 64" aria-hidden="true">'+(T[n]||'')+'</svg>'}

/* ---------- bord met eten: elk stuk is zo groot als het bedrag ---------- */
var ET={bonen:['#9a4a26','<g fill="#c77a4d"><ellipse cx="5" cy="5" rx="3.600" ry="2.200" transform="rotate(25 5 5)"/><ellipse cx="13" cy="9" rx="3.600" ry="2.200" transform="rotate(-35 13 9)"/><ellipse cx="5" cy="14" rx="3.600" ry="2.200" transform="rotate(-10 5 14)"/></g>'],
 groente:['#2c8c6a','<path d="M2 12q4-9 9-3M9 17q4-7 8-2" stroke="#8cc49b" stroke-width="1.800" fill="none" stroke-linecap="round"/>'],
 banaan:['#e0a019','<ellipse cx="6" cy="6" rx="5" ry="3.800" fill="#f3c65a" stroke="#a86f08" stroke-width="1"/><ellipse cx="14" cy="14" rx="4.500" ry="3.500" fill="#f3c65a" stroke="#a86f08" stroke-width="1"/>']};
var nr=0;
function patroon(e,id){return '<pattern id="'+id+'" width="18" height="18" patternUnits="userSpaceOnUse"><path d="M0 0h18v18H0z" fill="'+ET[e][0]+'"/>'+ET[e][1]+'</pattern>'}
function stip(e){var id='ks'+(++nr);return '<svg class="stip" viewBox="0 0 20 20" aria-hidden="true"><defs>'+patroon(e,id)+'</defs><circle cx="10" cy="10" r="9" fill="url(#'+id+')" stroke="#1b2350" stroke-width="1.500"/></svg>'}
function bord(dl){var s=dl.reduce(function(a,d){return a+d.waarde},0),a=-Math.PI/2,df='',w='',c=110,R=74;
 dl.forEach(function(d){var id='kb'+(++nr),b=a+d.waarde/s*2*Math.PI,x=function(h){return (c+R*Math.cos(h)).toFixed(2)+' '+(c+R*Math.sin(h)).toFixed(2)};
  df+=patroon(d.eten,id);w+='<path d="M'+c+' '+c+'L'+x(a)+'A'+R+' '+R+' 0 '+(b-a>Math.PI?1:0)+' 1 '+x(b)+'z" fill="url(#'+id+')" stroke="#fbfaf6" stroke-width="3" stroke-linejoin="round"><title>'+d.naam+': '+d.tekst+'</title></path>';a=b});
 return '<svg class="bord" viewBox="0 0 220 220" role="img" aria-label="Een bord met eten. Elk deel is zo groot als het bedrag. '+dl.map(function(d){return d.naam+': '+d.tekst}).join('. ')+'."><defs>'+df+'</defs><circle cx="110" cy="112" r="104" fill="#000" opacity=".13"/><circle cx="110" cy="110" r="104" fill="#1b2350"/><circle cx="110" cy="110" r="98" fill="#fbfaf6"/><circle cx="110" cy="110" r="80" fill="#e4e7ea"/>'+w+'</svg>'}

/* ---------- kommen ---------- */
function kommen(n,dg){var per=1,m=Math.ceil(n/dg);if(m>7){per=5;m=Math.ceil(Math.ceil(n/5)/dg)}if(m>7)return '';
 var k=Math.ceil(n/per),h=m*27+24,t='',d,i,q;for(d=0;d<dg;d++){q=Math.floor(k/dg)+(d<k%dg?1:0);for(i=0;i<q;i++)t+=g(d*52+8,h-24-27*(i+1)+2,1,kom());t+='<text x="'+(d*52+26)+'" y="'+(h-4)+'" text-anchor="middle" font-size="17" font-weight="700" fill="currentColor" font-family="inherit">'+(d+1)+'</text>'}
 return '<p class="st">Extra porties op dag 1 tot '+dg+'</p><svg class="km" viewBox="0 0 '+(dg*52)+' '+h+'" role="img" aria-label="'+n+' porties extra per week, verdeeld over '+dg+' dagen.">'+t+'</svg>'+(per>1?'<p class="st">Elke kom is 5 porties.</p>':'')}
function vier(leeg){var t='',i;for(i=0;i<4;i++)t+=g(i*46+2,2,1,kom('#e0a019',i>=4-leeg));return '<svg class="v4" viewBox="0 0 180 28" role="img" aria-label="Vier kommen. '+leeg+' ervan blijft over.">'+t+'</svg>'}
/* ---------- twee bedragen, zelfde maat ---------- */
function balken(l){var m=Math.max.apply(null,l.map(function(x){return x[1]}));return '<div class="bk">'+l.map(function(x){return '<p><span>'+x[0]+'</span><b>'+x[2]+'</b></p><i style="width:'+Math.max(1.5,x[1]/m*100).toFixed(1)+'%;background:'+x[3]+'"></i>'}).join('')+'</div>'}
return {kraam:kraam,scene:scene,tegel:tegel,bord:bord,stip:stip,kommen:kommen,vier:vier,balken:balken,namen:Object.keys(T)}})();
