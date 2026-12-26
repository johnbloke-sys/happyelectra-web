/* Module 'ontwerp' (0.372, John 25-12): welke machine werkt al, en welke is nog een ontwerp? Eén plek voor de hele site.
   0 = nog een ontwerp, 1 = wordt al gebruikt, 2 = al getest. Is een machine klaar? Zet hier 0 op 1. Prijslijst, hoofdstukken, 3D en de pagina ontwerp/ veranderen dan vanzelf mee.
   Uit te zetten in modules.js. Twi toont voorlopig Engels en Susu Frans, tot iemand die de taal thuis spreekt de zinnen heeft nagekeken. */
(function(){
"use strict";
var KLAAR={start:1,prem:1,was:0,pers:0,naai:0,tap:0,kist:0,besch:2};
var L={
 nl:{o:"Nog een ontwerp",k:"Wordt al gebruikt",g:"Al getest",een:"Dit is nog een ontwerp. We maken er eerst één en proberen hem samen uit.",doel:"Onze kokers worden al gebruikt. De Alles-Beschermer is al getest. De andere machines zijn nog een ontwerp.",koken:"De Alles-Koker Start en Premium worden al gebruikt. De Alles-Beschermer is al getest. De andere apparaten zijn nog een ontwerp.",meer:"Wat werkt al, en wat niet? ▶"},
 en:{o:"Still a design",k:"Already in use",g:"Already tested",een:"This is still a design. We make one first and try it out together.",doel:"Our cookers are already in use. The All-Protector has already been tested. The other machines are still a design.",koken:"The All-Cooker Start and Premium are already in use. The All-Protector has already been tested. The other devices are still a design.",meer:"What works already, and what does not? ▶"},
 fr:{o:"Encore un projet",k:"Déjà utilisé",g:"Déjà testé",een:"C’est encore un projet. Nous en fabriquons d’abord un exemplaire et nous l’essayons ensemble.",doel:"Nos cuiseurs sont déjà utilisés. Le Tout-Protecteur a déjà été testé. Les autres machines sont encore des projets.",koken:"Le Tout-Cuiseur Start et le Premium sont déjà utilisés. Le Tout-Protecteur a déjà été testé. Les autres appareils sont encore des projets.",meer:"Qu’est-ce qui marche déjà ? ▶"},
 es:{o:"Todavía un diseño",k:"Ya se usa",g:"Ya probado",een:"Esto todavía es un diseño. Primero hacemos uno y lo probamos juntos.",doel:"Nuestras ollas eléctricas ya se usan. El Todo-Protector ya se ha probado. Las otras máquinas todavía son un diseño.",koken:"La Todo-Cocina Start y la Premium ya se usan. El Todo-Protector ya se ha probado. Los otros aparatos todavía son un diseño.",meer:"¿Qué funciona ya, y qué no? ▶"},
 sw:{o:"Bado ni muundo tu",k:"Tayari inatumika",g:"Tayari imejaribiwa",een:"Huu bado ni muundo tu. Kwanza tunatengeneza kimoja na kukijaribu pamoja.",doel:"Majiko yetu ya umeme tayari yanatumika. Kinga-Yote tayari imejaribiwa. Mashine nyingine bado ni muundo tu.",koken:"Pika-Yote Start na Premium tayari zinatumika. Kinga-Yote tayari imejaribiwa. Vifaa vingine bado ni muundo tu.",meer:"Nini kinafanya kazi tayari, na nini bado? ▶"}};
function taal(){ var x=""; try{ x=(window.curUILang&&window.curUILang())||new URLSearchParams(location.search).get("lang")||document.documentElement.lang||"en"; }catch(e){ x="en"; } return String(x).slice(0,2); }
function l(){ var x=taal(); return L[x]||(x==="su"?L.fr:L.en); }
function aan(){ return !window.heMod||window.heMod("ontwerp"); }
function link(t){ var x=t||taal(); return "ontwerp/?lang="+encodeURIComponent(L[x]?x:x==="su"?"fr":"en"); }
var KL="display:inline-block;margin:2px 0;padding:2px 9px;border-radius:99px;font-size:13px;font-weight:700;line-height:1.45;border:1.5px solid ";
function label(k){ if(!aan()||!(k in KLAAR)) return ""; var t=l(), j=KLAAR[k];
 return '<span class="notr hestand" style="'+KL+(j?"#1e8a4a;background:rgba(30,138,74,.13)":"#b8790a;background:rgba(224,160,25,.17)")+'">'+(j===2?t.g:j?t.k:t.o)+'</span>'; }
function blok(zin){ if(!aan()) return ""; var t=l();
 return '<div class="notr hestandb" style="margin:8px 0 12px;padding:10px 12px;border-left:6px solid #e0a019;border-radius:0 12px 12px 0;background:rgba(224,160,25,.13)"><p style="margin:0">'+(t[zin]||t.een)+'</p><p style="margin:2px 0 0"><a href="'+link()+'" style="display:inline-flex;align-items:center;min-height:44px;font-weight:700;color:inherit">'+t.meer+'</a></p></div>'; }
window.HE_STAND={klaar:KLAAR,label:label,blok:blok,link:link,
 /* hoofdstuk 1 pers, 2 wasmachine, 6 koken; hoofdstuk 12 (naaien) zegt het al in de titel */
 hoofdstuk:function(nr){ return ({1:blok("een"),2:blok("een"),6:blok("koken")})[nr]||""; }};
})();
