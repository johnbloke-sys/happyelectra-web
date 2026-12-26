/* Module 'stemmen' (0.372, akkoord John 25-12): vier openingen op het startscherm, dezelfde feiten, elk voor een andere lezer.
   De stem volgt uit wat iemand zelf aantikt (waar woon je, wat wil je doen), nooit uit leeftijd. Zelf kiezen gaat altijd voor en blijft op dit toestel (he_stem).
   'Begin opnieuw' wist de keuze, want moeder en dochter gebruiken vaak dezelfde telefoon. Uit te zetten in modules.js.
   In het Nederlands en Spaans: u/usted voor 'rust' en 'mama', je/tú voor 'jong' en 'vak'. */
(function(){
"use strict";
var L={
 nl:{mk:["Je mag er meer kiezen.", "Klaar", "Past ook bij jou:"],ik:"Ik ben John.",o:{
   rust:"Wij werken aan wassen, naaien en koken op zonnestroom in Afrika. Onze kokers worden al gebruikt. De andere machines moeten we nog bouwen. Kijkt u rustig rond.",
   jong:"Ken jij je buurt goed? Er zijn betaalde taken. Je ziet vooraf wat een taak oplevert.",
   mama:"U weet hoe een wasdag gaat. Samen met u en iemand uit uw familie willen we een wasmachine op zonnestroom maken. Wat moet die volgens u kunnen?",
   vak:"Bouw of repareer jij? Kijk mee naar ons ontwerp en zeg wat beter kan."},
  k:{rust:"Rustig rondkijken",jong:"Een betaalde taak doen",mama:"Wassen op onze binnenplaats",vak:"Bouwen of repareren","":"Geen voorkeur"},
  kies:"Kies wat past",werkt:"Wat werkt al? ▶"},
 en:{mk:["You can choose more than one.", "Done", "Also for you:"],ik:"I am John.",o:{
   rust:"We are working on washing, sewing and cooking with solar power in Africa. Our cookers are already in use. We still have to build the other machines. Please take your time to look around.",
   jong:"Do you know your area well? There are paid tasks. You see in advance what a task pays.",
   mama:"You know how a washing day goes. Together with you and someone from your family, we want to make a washing machine that runs on solar power. What should it be able to do?",
   vak:"Do you build or repair things? Look at our design with us, and tell us what could be better."},
  k:{rust:"Just looking around",jong:"Doing a paid task",mama:"Washing on our compound",vak:"Building or repairing","":"No preference"},
  kies:"Choose what fits",werkt:"What works already? ▶"},
 fr:{mk:["Vous pouvez en choisir plusieurs.", "Terminé", "Aussi pour vous :"],ik:"Je suis John.",o:{
   rust:"Nous travaillons sur la lessive, la couture et la cuisine à l’énergie solaire en Afrique. Nos cuiseurs sont déjà utilisés. Il nous reste à construire les autres machines. Prenez le temps de regarder.",
   jong:"Vous connaissez bien votre quartier ? Il y a des tâches payées. Vous voyez d’avance ce qu’une tâche rapporte.",
   mama:"Vous savez comment se passe un jour de lessive. Avec vous et quelqu’un de votre famille, nous voulons créer une machine à laver à l’énergie solaire. Que doit-elle savoir faire, selon vous ?",
   vak:"Vous construisez ou réparez ? Regardez notre projet avec nous et dites-nous ce qui peut être mieux."},
  k:{rust:"Regarder tranquillement",jong:"Faire une tâche payée",mama:"Laver dans notre cour",vak:"Construire ou réparer","":"Pas de préférence"},
  kies:"Choisir ce qui convient",werkt:"Qu’est-ce qui marche déjà ? ▶"},
 es:{mk:["Puedes elegir más de una.", "Listo", "También para ti:"],ik:"Soy John.",o:{
   rust:"Trabajamos en lavar, coser y cocinar con energía solar en África. Nuestras ollas eléctricas ya se usan. Las otras máquinas todavía tenemos que construirlas. Mire con calma.",
   jong:"¿Conoces bien tu barrio? Hay tareas pagadas. Ves de antemano cuánto se paga por una tarea.",
   mama:"Usted sabe cómo es un día de lavado. Junto con usted y alguien de su familia queremos hacer una lavadora que funcione con energía solar. ¿Qué tendría que saber hacer, según usted?",
   vak:"¿Construyes o reparas cosas? Mira nuestro diseño con nosotros y dinos qué se puede mejorar."},
  k:{rust:"Mirar con calma",jong:"Hacer una tarea pagada",mama:"Lavar en nuestro patio",vak:"Construir o reparar","":"Sin preferencia"},
  kies:"Elegir lo que encaja",werkt:"¿Qué funciona ya? ▶"},
 sw:{mk:["Unaweza kuchagua zaidi ya moja.", "Tayari", "Pia kwa ajili yako:"],ik:"Mimi ni John.",o:{
   rust:"Tunafanyia kazi kufua, kushona na kupika kwa umeme wa jua barani Afrika. Majiko yetu ya umeme tayari yanatumika. Mashine nyingine bado tunahitaji kuzijenga. Angalia kwa utulivu.",
   jong:"Je, unalijua vizuri eneo lako? Kuna kazi zenye malipo. Unaona mapema kazi italipa kiasi gani.",
   mama:"Unajua siku ya kufua inavyokuwa. Pamoja nawe na mtu wa familia yako tunataka kutengeneza mashine ya kufulia inayotumia umeme wa jua. Kwa maoni yako, inapaswa kuweza kufanya nini?",
   vak:"Je, wewe hujenga au hutengeneza vitu? Angalia muundo wetu pamoja nasi, na utuambie nini kinaweza kuwa bora."},
  k:{rust:"Kutazama kwa utulivu",jong:"Kufanya kazi yenye malipo",mama:"Kufua kwenye boma letu",vak:"Kujenga au kutengeneza","":"Sina upendeleo"},
  kies:"Chagua kinachofaa",werkt:"Nini kinafanya kazi tayari? ▶"}};
var KEUS=["rust","jong","mama","vak",""], open=false;
var nu=""; /* taal zoals applyAll() hem doorgeeft; de taalknop zelf loopt soms een tel achter */
function taal(){ return nu||(window.curUILang&&window.curUILang())||"en"; }
function l(){ var x=taal(); return L[x]||(x==="su"?L.fr:L.en); }
/* Twi en Susu houden hun eigen opening; liever de eigen taal dan een Engelse of Franse stem */
function eigen(){ return !!L[taal()]; }
function aan(){ return !window.heMod||window.heMod("stemmen"); }
function lees(){ try{ var o=JSON.parse(localStorage.getItem("he_stem")); if(o&&KEUS.indexOf(o.v)>=0) return o; }catch(e){} return {v:"",z:0}; }
/* m = alle keuzes, v = de eerste keuze: die bepaalt de opening (John 26-12-2026: je mag er meer kiezen) */
var DOEL={rust:"#look-around",jong:"#earn",mama:"#our-goal",vak:"#work-with-us"};
function meer(){ return !window.heMod||window.heMod("meerkeuze"); }
function lijst(){ var o=lees(), m=Array.isArray(o.m)?o.m.filter(function(k){ return k&&KEUS.indexOf(k)>=0; }):[]; return o.v?(m[0]===o.v?m:[o.v]):[]; }
function bewaar(v,z,m){ try{ if(!v&&!z) localStorage.removeItem("he_stem"); else localStorage.setItem("he_stem",JSON.stringify(m&&m.length>1?{v:v,z:z?1:0,m:m}:{v:v,z:z?1:0})); }catch(e){} }
var gewoon=null; /* de gewone opening, zoals applyAll() hem net heeft neergezet */
function zet(vers,taalNu){ if(taalNu) nu=taalNu; var st=document.querySelector('.book>header [data-t="subtitle"]'), rij=document.getElementById("hestem"); if(!st||!rij) return; if(vers) gewoon=st.innerHTML;
 if(!aan()){ rij.hidden=true; return; }
 var t=l(), v=eigen()?lees().v:""; rij.hidden=false;
 if(v&&t.o[v]){ st.textContent=""; var b=document.createElement("b"); b.textContent=t.ik; st.appendChild(b); st.appendChild(document.createTextNode(" "+t.o[v])); st.classList.add("notr"); } else { if(gewoon!==null&&st.classList.contains("notr")) st.innerHTML=gewoon; st.classList.remove("notr"); }
 var ls=eigen()&&v?lijst():[], sl=taal()+"|"+ls.join()+"|"+open; if(rij.dataset.k===sl) return; rij.dataset.k=sl;
 rij.innerHTML='<div class="hsrij"><a href="'+(window.HE_STAND?window.HE_STAND.link(taal()):"ontwerp/")+'">'+t.werkt+'</a>'+(eigen()?'<button type="button" id="hskies" aria-expanded="'+open+'">'+t.kies+(open?" ▴":" ▾")+'</button>':'')+'</div>'+
  (ls.length>1&&!open?'<p class="hsook">'+t.mk[2]+' '+ls.slice(1).map(function(k){ return '<a href="'+DOEL[k]+'">'+t.k[k]+' ▶</a>'; }).join(' ')+'</p>':'')+
  (open&&eigen()&&meer()?'<p class="hsook">'+t.mk[0]+'</p>':'')+
  (open&&eigen()?'<div class="hsopt" role="group" aria-label="'+t.kies+'">'+KEUS.map(function(k){ return '<button type="button" data-stem="'+k+'" aria-pressed="'+(meer()&&k?ls.indexOf(k)>=0:k===v)+'">'+t.k[k]+'</button>'; }).join("")+(meer()?'<button type="button" id="hsklaar">'+t.mk[1]+'</button>':'')+'</div>':"");
}
/* v = stem, zelf = de bezoeker koos hem zelf; een zelf gekozen stem wordt nooit vanzelf vervangen */
function kies(v,zelf){ if(KEUS.indexOf(v)<0||!aan()) return; if(!zelf&&lees().z) return; bewaar(v,zelf); zet(); }
var ROL={aanmeld:"jong",scout:"jong",ondernemer:"vak",jong_gh:"vak",jong_nl:"vak",giver:"rust"};
document.addEventListener("click",function(e){ var b=e.target&&e.target.closest&&e.target.closest("button"); if(!b||!aan()) return;
 if(b.id==="hskies"){ open=!open; zet(); return; }
 if(b.id==="hsklaar"){ open=false; zet(); var hk=document.getElementById("hskies"); if(hk) hk.focus({preventScroll:true}); return; }
 if(meer()&&b.dataset.stem&&b.closest("#hestem")){ var ks=lijst(), i=ks.indexOf(b.dataset.stem); if(i>=0) ks.splice(i,1); else ks.push(b.dataset.stem); bewaar(ks[0]||"",ks.length>0,ks); zet(); var zelfde=document.querySelector('#hestem [data-stem="'+b.dataset.stem+'"]'); if(zelfde) zelfde.focus({preventScroll:true}); return; }
 if(b.dataset.stem!==undefined&&b.closest("#hestem")){ open=false; kies(b.dataset.stem,true); var h=document.getElementById("hskies"); if(h) h.focus({preventScroll:true}); return; }
 var v=b.id==="washbtn"?"mama":b.id==="naaibtn"||b.id==="skbtn"?"vak":b.closest("#rolegroups")?ROL[b.dataset.r]:undefined;
 if(v) setTimeout(function(){ if(b.getAttribute("aria-pressed")==="true") kies(v,false); },0);
 else if(b.classList.contains("r2btn")) setTimeout(function(){ var nu=lees(), r=""; try{ r=sessionStorage.getItem("he_regio2")||""; }catch(x){} if(r==="nl"&&!nu.v) kies("rust",false); else if(r==="af"&&!nu.z&&nu.v==="rust") kies("",false); },90);
});
/* vóór de knop zelf aan de beurt is, zodat het startscherm meteen weer de gewone opening toont */
document.addEventListener("click",function(e){ if(e.target&&e.target.closest&&e.target.closest("#reset")){ bewaar("",0); open=false; } },true);
var s=document.createElement("style"); s.textContent='.hsook{margin:4px 0;text-align:center;font-size:16px}.hsook a{display:inline-flex;align-items:center;min-height:44px;padding:0 6px;color:inherit;font-weight:700}#hsklaar{font-weight:800!important}#hestem{margin:6px auto 2px;width:100%;max-width:560px}#hestem .hsrij{display:flex;flex-wrap:wrap;gap:4px 18px;justify-content:center}#hestem .hsrij>*{display:inline-flex;align-items:center;min-height:44px;padding:0 6px;border:0;background:none;color:inherit;font:inherit;font-size:16px;font-weight:700;text-decoration:underline;text-underline-offset:4px;cursor:pointer}#hestem .hsopt{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:8px;margin:4px 0 8px}#hestem .hsopt button{min-height:48px;padding:6px 10px;border:2px solid #2a3a8f;border-radius:12px;background:var(--panel,#fff);color:var(--ink,#1d2433);font:inherit;font-size:16px;font-weight:700;line-height:1.25;cursor:pointer}#hestem .hsopt button[aria-pressed="true"]{background:#1b2350;color:#fff;border-color:#e0a019}:root[data-theme="dark"] #hestem .hsopt button{border-color:#8fa3d9}'; document.head.appendChild(s);
window.HE_STEM={zet:zet,kies:kies,nu:function(){ return aan()?lees().v:""; }};
})();
