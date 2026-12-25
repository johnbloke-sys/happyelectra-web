/* Tekeningen bij de prijslijst (akkoord John 25-12-2026: per apparaat een tekening; het label 'in proef' of 'ontwerp' komt uit HE_STAND).
   Zelfde kleuren als kraam/plaatjes.js. Los bestand: een tekening vervangen kan hier. HE_PRIJS('was') geeft de tekening, of niets als de naam onbekend is.
   Uitzetten: kraam op aan:0 in modules.js. Het zijn vereenvoudigde tekeningen, geen bouwtekeningen. */
window.HE_PRIJS=(function(){
"use strict";
function p(d,f){return '<path d="'+d+'" fill="'+f+'"/>'}
function l(d,k,w){return '<path d="'+d+'" fill="none" stroke="'+k+'" stroke-width="'+w+'" stroke-linecap="round" stroke-linejoin="round"/>'}
function g(x,y,s,t){return '<g transform="translate('+x+' '+y+') scale('+s+')">'+t+'</g>'}
var zon=p('M0 6L28 0v16L0 22z','#1b2350')+l('M9.500 4v16M18.500 2v16M0 14l28-6','#8fb0b8',1.2), /* zonnepaneel 28 x 22 */
koker=p('M2 9h36v24a6 6 0 0 1-6 6H8a6 6 0 0 1-6-6z','#fbfaf6')+p('M0 4h40v6H0zM16 0h8v4h-8z','#c0392b')+'<circle cx="20" cy="26" r="4" fill="#5a5f6e"/>',
regel=function(n){return '<rect x=".75" y=".75" width="'+(n>1?30:20)+'" height="23" fill="#fbfaf6" stroke="#5a5f6e" stroke-width="1.500"/>'+p('M4 4.500h'+(n>1?23.5:13.5)+'v6H4z','#1b2350')+(n>1?'<circle cx="10" cy="17" r="3.500" fill="#e0a019"/><circle cx="21.500" cy="17" r="3.500" fill="#e0a019"/>':'<circle cx="10.750" cy="17" r="3.500" fill="#e0a019"/>')},
pan=p('M3 6h38v18a6 6 0 0 1-6 6H9a6 6 0 0 1-6-6z','#aeb7c1')+p('M9 10h5v15H9z','#e3e8ed')+p('M0 2h44v5H0z','#8793a0');
var T={
/* pers: hendel, schijf en emmer met gaatjes, water loopt eruit */
pers:p('M10 14h5v44h-5z','#6d7480')+p('M6 56h52v4H6z','#6d7480')+l('M12 17L58 9','#6d7480',5)+l('M36 14v14','#5a5f6e',4)+p('M23 27h26v5H23z','#c9985a')+p('M21 30h30l-3 22H24z','#5b8aa6')+p('M24 32h24v5q-12 5-24 0z','#fbfaf6')+l('M29 44v.1M36 44v.1M43 44v.1','#fbfaf6',3)+l('M30 54v3M42 54v3','#2a78d6',2.5),
/* wasmachine: ton in een stalen frame, met zonnepaneel */
was:g(33,2,.98,zon)+l('M10 58l8-28M54 58l-8-28M6 58h52','#6d7480',4)+'<circle cx="32" cy="39" r="17" fill="#5b8aa6"/><circle cx="32" cy="39" r="11" fill="#d7e6ee"/>'+l('M24 40q4-5 8 0t8 0','#2a78d6',3),
/* naaimachine op zonnestroom */
naai:g(34,2,.92,zon)+p('M4 50h56v5H4z','#c9985a')+p('M9 55h4v7H9zM51 55h4v7h-4z','#c9985a')+p('M12 44h40v6H12z','#2b303b')+p('M42 26h9v18h-9z','#2b303b')+p('M14 26h32v8H14z','#2b303b')+p('M14 32h8v7h-8z','#2b303b')+l('M18 39v6','#8793a0',2)+'<circle cx="54" cy="31" r="5" fill="#e0a019"/>'+l('M18 24q6-6 12 0','#c0392b',2),
/* regelaar met waterkoker */
besch:g(4,26,1.05,regel(1))+p('M34 24h20l3 30H31z','#8793a0')+p('M34 20h20v5H34z','#5a5f6e')+l('M57 28q7 8 0 18','#5a5f6e',4)+p('M34 30l-6-3 5 10z','#8793a0')+l('M25 50h7','#1d2433',2.5),
start:g(3,31,1,regel(1))+g(25,16,.92,koker)+l('M23 51h4','#1d2433',2.5),
prem:g(16,35,1,regel(2))+g(2,6,.7,koker)+g(34,6,.7,koker),
pan:g(8,16,1.1,pan),
/* kookplaat in een kist die de warmte vasthoudt */
kist:g(33,1,.98,zon)+p('M6 32h52v26H6z','#c9985a')+p('M11 37h42v21H11z','#f0cb8c')+p('M6 28l20-12 3 5L11 32z','#a8674a')+g(18,33,.64,pan)+p('M16 52h32v4H16z','#2b303b')+l('M22 54h20','#e8762c',2),
/* vat met kraan, zonnepaneel en thermosfles */
tap:g(2,2,.9,zon)+p('M8 26h26v26H8z','#aeb7c1')+p('M12 30h5v18h-5z','#e3e8ed')+p('M6 23h30v5H6z','#8793a0')+p('M8 52h4v8H8zM30 52h4v8h-4z','#6d7480')+l('M34 42h9v5','#5a5f6e',4)+l('M43 50v3','#2a78d6',2.5)+p('M46 38h12v22H46z','#c0392b')+p('M48 32h8v6h-8z','#1b2350')
};
return function(n){return T[n]&&(!window.heMod||window.heMod('kraam'))?'<svg viewBox="0 0 64 64" aria-hidden="true" class="hepr" style="display:block;width:88px;height:88px;margin:4px 0 8px;border-radius:14px;background:#f4e3c0">'+T[n]+'</svg>':''}
})();
