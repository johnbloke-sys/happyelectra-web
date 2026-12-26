/* Tekeningen bij de prijslijst (akkoord John 25-12-2026: per apparaat een tekening; het label 'in proef' of 'ontwerp' komt uit HE_STAND).
   Zelfde kleuren als kraam/plaatjes.js. Los bestand: een tekening vervangen kan hier. HE_PRIJS('was') geeft de tekening, of niets als de naam onbekend is.
   Uitzetten: kraam op aan:0 in modules.js. Het zijn vereenvoudigde tekeningen, geen bouwtekeningen. */
window.HE_PRIJS=(function(){
"use strict";
function p(d,f){return '<path d="'+d+'" fill="'+f+'"/>'}
function l(d,k,w){return '<path d="'+d+'" fill="none" stroke="'+k+'" stroke-width="'+w+'" stroke-linecap="round" stroke-linejoin="round"/>'}
function g(x,y,s,t){return '<g transform="translate('+x+' '+y+') scale('+s+')">'+t+'</g>'}
/* bedieningspaneel, even breed als de koker: grote omlijnde knop (tijdschakelaar), gekleurde knop (vermogensregelaar) en ledlampje (John 26-12) */
function paneel(x,y,w){var a=x+w*.27,b=x+w*.64,c=x+w-3.2,m=y+8.5,k=w/32;return '<rect x="'+x+'" y="'+y+'" width="'+w+'" height="17" rx="1.500" fill="#fbfaf6" stroke="#5a5f6e" stroke-width="1.500"/><circle cx="'+a+'" cy="'+m+'" r="'+(2.2+3.6*k)+'" fill="#fff" stroke="#2b303b" stroke-width="1.600"/>'+l('M'+a+' '+m+'v-'+(1+2.6*k),'#2b303b',1.4)+'<circle cx="'+b+'" cy="'+m+'" r="'+(1.6+2.6*k)+'" fill="#e0a019"/>'+l('M'+b+' '+m+'l'+(1+1.4*k)+' -'+(1+1.4*k),'#7a4f00',1.2)+'<circle cx="'+c+'" cy="'+m+'" r="1.600" fill="#2e9e4f"/>'}
/* rijstkoker op een laag houten tafeltje, ongeveer 8 cm boven de grond */
function rijst(x,w){var m=x+w/2;return p('M'+(m-4)+' 29h8v3h-8z','#c0392b')+p('M'+(x+1)+' 36q'+(w/2-1)+'-8 '+(w-2)+' 0z','#c0392b')+p('M'+x+' 36h'+w+'v13q0 4-4 4H'+(x+4)+'q-4 0-4-4z','#fbfaf6')+'<circle cx="'+m+'" cy="45" r="3" fill="#5a5f6e"/>'+p('M'+(x-1)+' 53h'+(w+2)+'v4H'+(x-1)+'z','#c9985a')+p('M'+(x+1)+' 57h4v5h-4zM'+(x+w-5)+' 57h4v5h-4z','#a8674a')}
var zon=p('M0 6L28 0v16L0 22z','#1b2350')+l('M9.500 4v16M18.500 2v16M0 14l28-6','#8fb0b8',1.2), /* zonnepaneel 28 x 22 */
pan=p('M3 6h38v18a6 6 0 0 1-6 6H9a6 6 0 0 1-6-6z','#aeb7c1')+p('M9 10h5v15H9z','#e3e8ed')+p('M0 2h44v5H0z','#8793a0');
var T={
/* pers: paal met hefboom en drukschijf, de kleding zit in de emmer, geen waterbak eronder (John 26-12) */
pers:p('M7 12h5v50H7z','#6d7480')+l('M9.500 16L60 8','#6d7480',4.5)+l('M60 8v.1','#c0392b',7)+l('M32 13v14','#5a5f6e',3.5)+p('M25 27h14l4 7q-11 4.500-22 0z','#8793a0')+'<ellipse cx="32" cy="27" rx="7" ry="1.800" fill="#aeb7c1"/>'+'<ellipse cx="32" cy="39" rx="17" ry="6.500" fill="#5a5f6e"/>'+p('M18 40q1-6 7-5q4-4 9-1q8-2 12 6q-14 7-28 0z','#c0392b')+p('M26 42q2-7 9-5q6-1 7 6q-8 3-16-1z','#e0a019')+p('M15 39a17 6.500 0 0 0 34 0l-4 20q-13 5-26 0z','#8793a0')+l('M15 39a17 6.500 0 0 0 34 0','#aeb7c1',1.8)+l('M21 52q11 3 22 0','#5a5f6e',1.5)+l('M13 50v3M15 57v3M52 50v3M50 57v3','#2a78d6',2.8),
/* wasmachine: trommel met een T-shirt met twee gelijke mouwen en bellen, met zonnepaneel (John 26-12) */
was:g(33,2,.98,zon)+l('M10 58l8-28M54 58l-8-28M6 58h52','#6d7480',4)+'<circle cx="32" cy="39" r="17" fill="#5b8aa6"/><circle cx="32" cy="39" r="12.500" fill="#d7e6ee"/>'+p('M27.500 33h2q2.500 2.500 5 0h2l5 3.500-2.500 3.500-2.500-1.500V47h-9v-8.500L25 40l-2.500-3.500z','#c0392b')+p('M25 48q7-3 13 0q-6 4-13 0z','#e0a019')+'<g fill="none" stroke="#2a78d6" stroke-width="1.500"><circle cx="41" cy="44" r="2"/><circle cx="23.500" cy="43.500" r="1.800"/><circle cx="32" cy="29.500" r="1.600"/></g>',
/* naaimachine op zonnestroom */
naai:g(34,2,.92,zon)+p('M4 50h56v5H4z','#c9985a')+p('M9 55h4v7H9zM51 55h4v7h-4z','#c9985a')+p('M12 44h40v6H12z','#2b303b')+p('M42 26h9v18h-9z','#2b303b')+p('M14 26h32v8H14z','#2b303b')+p('M14 32h8v7h-8z','#2b303b')+l('M18 39v6','#8793a0',2)+'<circle cx="54" cy="31" r="5" fill="#e0a019"/>'+l('M18 24q6-6 12 0','#c0392b',2),
/* Alles-Beschermer: laag kastje met alleen een knop, de waterkoker staat er altijd bovenop (John 26-12) */
besch:p('M22 20h22l4 27H18z','#aeb7c1')+p('M24 24h4l-2 20h-5z','#e3e8ed')+p('M23 15h20v5H23z','#5a5f6e')+p('M29 11h8v4h-8z','#5a5f6e')+p('M20 27l-10-8 1 11 7 6z','#aeb7c1')+l('M44 24q12 2 11 11q-1 7-8 7','#2b303b',4)+l('M48 53q10 0 10 8','#5a5f6e',2.5)+'<rect x="18" y="47" width="30" height="12" rx="1.500" fill="#fbfaf6" stroke="#5a5f6e" stroke-width="1.500"/><circle cx="33" cy="53" r="3.600" fill="#e0a019"/>',
/* Alles-Koker Start: paneel even breed als de rijstkoker, erboven; koker op een laag houten tafeltje (John 26-12) */
start:l('M16 13Q8 12 10 1','#5a5f6e',2.2)+l('M48 13q10 3 8 20q-1 14-8 16','#5a5f6e',2.2)+paneel(16,5,32)+rijst(16,32),
/* Premium: twee keer hetzelfde, elk paneel boven zijn eigen koker, met een snoer van paneel naar paneel */
prem:l('M5 12Q0 11 2 1','#5a5f6e',2.2)+l('M28 14q4 8 8 0','#5a5f6e',2.2)+l('M28 18q7 15 0 31M61 18q3.500 16 0 31','#5a5f6e',1.8)+paneel(3,7,25)+paneel(36,7,25)+rijst(3,25)+rijst(36,25),
/* stalen pan die in de rijstkoker zakt: de koker is half doorzichtig (John 26-12) */
pan:g(12,11,.9,pan)+'<path d="M13 27h38v25q0 5-5 5H18q-5 0-5-5z" fill="#fbfaf6" fill-opacity=".48" stroke="#5a5f6e" stroke-width="1"/><circle cx="32" cy="48" r="3" fill="#5a5f6e" fill-opacity=".8"/>'+p('M17 57h5v4h-5zM42 57h5v4h-5z','#5a5f6e'),
/* kookplaat in een kist die de warmte vasthoudt */
kist:g(33,1,.98,zon)+p('M6 32h52v26H6z','#c9985a')+p('M11 37h42v21H11z','#f0cb8c')+p('M6 28l20-12 3 5L11 32z','#a8674a')+g(18,33,.64,pan)+p('M16 52h32v4H16z','#2b303b')+l('M22 54h20','#e8762c',2),
/* vat met kraan, zonnepaneel en thermosfles */
tap:g(2,2,.9,zon)+p('M8 26h26v26H8z','#aeb7c1')+p('M12 30h5v18h-5z','#e3e8ed')+p('M6 23h30v5H6z','#8793a0')+p('M8 52h4v8H8zM30 52h4v8h-4z','#6d7480')+l('M34 42h9v5','#5a5f6e',4)+l('M43 50v3','#2a78d6',2.5)+p('M46 38h12v22H46z','#c0392b')+p('M48 32h8v6h-8z','#1b2350')
};
return function(n){return T[n]&&(!window.heMod||window.heMod('kraam'))?'<svg viewBox="0 0 64 64" aria-hidden="true" class="hepr" style="display:block;width:88px;height:88px;margin:4px 0 8px;border-radius:14px;background:#f4e3c0">'+T[n]+'</svg>':''}
})();
