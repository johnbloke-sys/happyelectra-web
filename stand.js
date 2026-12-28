/* Module 'ontwerp' (0.372, John 25-12): welke machine werkt al, en welke is nog een ontwerp? Eén plek voor de hele site.
   0 = nog een ontwerp, 1 = wordt al gebruikt, 2 = al getest. Is een machine klaar? Zet hier 0 op 1. Prijslijst, hoofdstukken, 3D en de pagina ontwerp/ veranderen dan vanzelf mee.
   Uit te zetten in modules.js. Twi toont voorlopig Engels en Susu Frans, tot iemand die de taal thuis spreekt de zinnen heeft nagekeken. */
(function(){
"use strict";
var KLAAR={start:1,prem:1,was:0,pers:0,naai:0,tap:0,kist:0,besch:2};
var L={
 nl:{o:"Die moeten we nog bouwen. Bouw je mee?",k:"Wordt al gebruikt",g:"Al getest",een:"Die moeten we nog bouwen. Bouw je mee? We maken er eerst één en proberen hem samen uit.",doel:"Onze kokers worden al gebruikt. De Alles-Beschermer is al getest. De andere machines moeten we nog bouwen. Bouw je mee?",koken:"De Alles-Koker Start en Premium worden al gebruikt. De Alles-Beschermer is al getest. De andere apparaten moeten we nog bouwen. Bouw je mee?",meer:"Wat werkt al, en wat niet? ▶"},
 en:{o:"We still have to build this one. Will you help?",k:"Already in use",g:"Already tested",een:"We still have to build this one. Will you help? We make one first and try it out together.",doel:"Our cookers are already in use. The All-Protector has already been tested. We still have to build the other machines. Will you help?",koken:"The All-Cooker Start and Premium are already in use. The All-Protector has already been tested. We still have to build the other devices. Will you help?",meer:"What works already, and what does not? ▶"},
 fr:{o:"Il reste à la construire. Vous nous aidez ?",k:"Déjà utilisé",g:"Déjà testé",een:"Il reste à la construire. Vous nous aidez ? Nous en fabriquons d’abord un exemplaire et nous l’essayons ensemble.",doel:"Nos cuiseurs sont déjà utilisés. Le Tout-Protecteur a déjà été testé. Il reste à construire les autres machines. Vous nous aidez ?",koken:"Le Tout-Cuiseur Start et le Premium sont déjà utilisés. Le Tout-Protecteur a déjà été testé. Il reste à construire les autres appareils. Vous nous aidez ?",meer:"Qu’est-ce qui marche déjà ? ▶"},
 es:{o:"Todavía hay que construirla. ¿Nos ayudas?",k:"Ya se usa",g:"Ya probado",een:"Todavía hay que construirla. ¿Nos ayudas? Primero hacemos uno y lo probamos juntos.",doel:"Nuestras ollas eléctricas ya se usan. El Todo-Protector ya se ha probado. Todavía hay que construir las otras máquinas. ¿Nos ayudas?",koken:"La Todo-Cocina Start y la Premium ya se usan. El Todo-Protector ya se ha probado. Todavía hay que construir los otros aparatos. ¿Nos ayudas?",meer:"¿Qué funciona ya, y qué no? ▶"},
 sw:{o:"Bado tunahitaji kuijenga. Utatusaidia?",k:"Tayari inatumika",g:"Tayari imejaribiwa",een:"Bado tunahitaji kuijenga. Utatusaidia? Kwanza tunatengeneza kimoja na kukijaribu pamoja.",doel:"Majiko yetu ya umeme tayari yanatumika. Kinga-Yote tayari imejaribiwa. Bado tunahitaji kujenga mashine nyingine. Utatusaidia?",koken:"Pika-Yote Start na Premium tayari zinatumika. Kinga-Yote tayari imejaribiwa. Bado tunahitaji kujenga vifaa vingine. Utatusaidia?",meer:"Nini kinafanya kazi tayari, na nini bado? ▶"}};
function taal(){ var x=""; try{ x=(window.curUILang&&window.curUILang())||new URLSearchParams(location.search).get("lang")||document.documentElement.lang||"en"; }catch(e){ x="en"; } return String(x).slice(0,2); }
function l(){ var x=taal(); return L[x]||(x==="su"?L.fr:L.en); }
function aan(){ return !window.heMod||window.heMod("ontwerp"); }
function link(t){ var x=t||taal(); return "ontwerp/?lang="+encodeURIComponent(L[x]?x:x==="su"?"fr":"en"); }
var KL="display:inline-block;margin:2px 0;padding:2px 9px;border-radius:99px;font-size:13px;font-weight:700;line-height:1.45;border:1.5px solid ";
function label(k){ if(!aan()||!(k in KLAAR)) return ""; var t=l(), j=KLAAR[k];
 return '<span class="notr hestand" style="'+KL+(j?"#1e8a4a;background:rgba(30,138,74,.13)":"#b8790a;background:rgba(224,160,25,.17)")+'">'+(j===2?t.g:j?t.k:t.o)+'</span><small class="notr" style="display:block">'+heMelding('apparaat',taal())+'</small>'; }
function blok(zin){ if(!aan()) return ""; var t=l();
 return '<div class="notr hestandb" style="margin:8px 0 12px;padding:10px 12px;border-left:6px solid #e0a019;border-radius:0 12px 12px 0;background:rgba(224,160,25,.13)"><p style="margin:0">'+(t[zin]||t.een)+'</p><p style="margin:2px 0 0"><a href="'+link()+'" style="display:inline-flex;align-items:center;min-height:44px;font-weight:700;color:inherit">'+t.meer+'</a></p></div>'; }
window.HE_STAND={klaar:KLAAR,label:label,blok:blok,link:link,
 /* hoofdstuk 1 pers, 2 wasmachine, 6 koken; hoofdstuk 12 (naaien) zegt het al in de titel */
 hoofdstuk:function(nr){ return ({1:blok("een"),2:blok("een"),6:blok("koken")})[nr]||""; }};
})();
