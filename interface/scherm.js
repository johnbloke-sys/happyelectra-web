/* Startscherm in drie standen, één paneel voor de instellingen, en de knop Meer (John 25-12-2026). Nieuw bestand: de bestaande schermen en teksten veranderen niet.
   Teksten eerst alleen in het Nederlands. Komt er een taal bij: vul T aan en zet de taal erbij in TALEN in profiel.js. */
(function(){
'use strict';
var P=window.HE_PROFIEL; if(!P||window.HE_SCHERM) return; window.HE_SCHERM=1;
var D=document, H=D.documentElement, SITE=P.deel==='site';
var T={nl:{
 meer:'Meer', minder:'Minder', kop:'Hoe wil jij de site zien?', uit:'Kies wat jij prettig vindt. Je ziet het meteen. Je keuze blijft op dit toestel.',
 hoeveel:'Hoeveel op één scherm', rustig:'Rustig', gewoon:'Gewoon', vol:'Vol', rustigu:'Alleen de belangrijkste knoppen', gewoonu:'De meest gebruikte knoppen', volu:'Alle knoppen', hoeu:'Wat je niet ziet, staat achter de knop Meer.',
 letters:'Letters', l0:'Gewoon', l1:'Groot', l2:'Heel groot',
 licht:'Licht of donker', auto:'Zoals mijn telefoon', light:'Licht', dark:'Donker', buiten:'Buiten in de zon',
 oud:'Andere instellingen', oudu:'Voorlezen, uitleg en snelknoppen', deel:'Stuur mijn stijl door', deelu:'De ander ziet de site dan zoals jij. Er gaat niets over jou mee.', deelt:'Zo zie ik de site prettig. Probeer het ook:', gekopieerd:'De link is gekopieerd', terug:'Zet terug', klaar:'Klaar', dicht:'Sluiten',
 vraag:'Deze link heeft een andere stijl', vraagu:'Jij hebt al een eigen stijl gekozen. Wil je deze proberen?', ja:'Ja, probeer', nee:'Nee, houd mijn stijl', knop:'Letters en licht' }};
function taal(){ var l=''; try{ l=(SITE&&window.curUILang&&window.curUILang())||H.lang||''; }catch(e){} return String(l).slice(0,2); }
function t(k){ var x=T[taal()]; return x&&x[k]||T.nl[k]; }
function klaar(){ return !!T[taal()]; }
function el(n,c,x){ var e=D.createElement(n); if(c) e.className=c; if(x!==undefined) e.textContent=x; return e; }
function knop(c,x,f){ var b=el('button',c,x); b.type='button'; b.addEventListener('click',f); return b; }
var css=el('style'); css.id='he-scherm-css'; css.textContent=
 '.hep-meer{display:flex;align-items:center;justify-content:center;gap:10px;width:100%;max-width:560px;min-height:56px;margin:14px auto;padding:10px 16px;box-sizing:border-box;border:2px solid var(--line,#8a93ad);border-radius:16px;background:var(--panel,#fff);color:var(--ink,#1d2433);font-family:inherit;font-weight:700;font-size:17px;line-height:1.25;cursor:pointer;touch-action:manipulation}.hep-meer svg{width:18px;height:18px;transition:transform .15s}.hep-meer[aria-expanded="true"] svg{transform:rotate(180deg)}'
 +'html:not([data-scherm]) .hep-meer,html[data-hoeveel="vol"] .hep-meer,html[data-waar="anders"] .hep-meer,html[data-waar="thuis"] #hep-meer2,html[data-waar="rond"] #hep-meer1{display:none!important}'
 +'html[data-scherm][data-waar="thuis"][data-hoeveel="rustig"] .hep-meer,html[data-scherm][data-waar="thuis"][data-hoeveel="gewoon"] .hep-meer{grid-column:1/-1}'
 /* de balk op één regel: teken boven, woord onder */
 +'html.hep-balk header .tools{display:grid!important;grid-template-columns:repeat(4,minmax(0,1fr));gap:6px;padding-left:0;padding-right:0;max-width:560px;margin-left:auto;margin-right:auto;align-items:stretch}html.hep-balk[data-hoeveel="rustig"]:not([data-meer]) header .tools{grid-template-columns:repeat(3,minmax(0,1fr))}'
 +'html.hep-balk header .tools>.langwrap{display:block;position:relative;min-width:0;margin:0}html.hep-balk header .tools :is(#lang-toggle,#contactjump,#zoekknop,#snelset){display:grid!important;grid-template-columns:auto auto;align-content:center;justify-content:center;justify-items:center;align-items:center;gap:4px 3px;width:100%!important;min-width:0!important;min-height:60px!important;height:100%;margin:0!important;padding:6px 0!important;border-radius:14px!important;font-size:12.5px!important;line-height:1.15!important;font-weight:600!important;letter-spacing:-.01em;white-space:nowrap;box-sizing:border-box}html.hep-balk header .tools :is(#lang-toggle,#contactjump,#zoekknop,#snelset) :is(.hico,svg){grid-column:1/-1;margin:0!important}'
 +'html.hep-balk[data-hoeveel="rustig"] header .tools :is(#lang-toggle,#contactjump,#zoekknop,#snelset){font-size:15px!important;min-height:66px!important}html.hep-balk[data-letters="2"] header .tools :is(#lang-toggle,#contactjump,#zoekknop,#snelset){font-size:13px!important}html.hep-balk[data-letters="2"][data-hoeveel="gewoon"] header .tools{grid-template-columns:repeat(2,minmax(0,1fr))}html.hep-balk[data-letters="1"][data-hoeveel="gewoon"] header .tools :is(#lang-toggle,#contactjump,#zoekknop,#snelset){font-size:11.6px!important}@media(max-width:350px){html.hep-balk[data-hoeveel="gewoon"] header .tools{grid-template-columns:repeat(2,minmax(0,1fr))}html.hep-balk[data-hoeveel="gewoon"] header .tools :is(#lang-toggle,#contactjump,#zoekknop,#snelset){font-size:14px!important}html.hep-balk[data-hoeveel="rustig"] header .tools :is(#lang-toggle,#contactjump,#zoekknop,#snelset){font-size:12.8px!important}html.hep-balk[data-letters="2"][data-hoeveel="rustig"] header .tools :is(#lang-toggle,#contactjump,#zoekknop,#snelset){font-size:11.4px!important}}html.hep-balk header .tools>#themaseg{grid-column:1/-1;justify-self:center}'
 +'html.hep-balk.let-groot header .tools{zoom:1}'
 /* paneel */
 +'#hep{position:fixed;inset:0;z-index:2147483000;background:rgba(10,14,28,.55);display:flex;align-items:flex-end;justify-content:center}#hep[hidden]{display:none}.hep-v{--i:#1d2433;--b:#fff;--r:#5b6580;--g:#eef1f8;background:var(--b);color:var(--i);width:100%;max-width:560px;max-height:88vh;max-height:88dvh;overflow:auto;border-radius:20px 20px 0 0;padding:14px 16px 0;box-sizing:border-box;font-family:Inter,system-ui,sans-serif;font-size:16px;line-height:1.45}@media(min-width:700px){#hep{align-items:center}.hep-v{border-radius:20px}}'
 +'html[data-licht="donker"] .hep-v{--i:#f1efe8;--b:#1b2338;--r:#9fb0dc;--g:#28324e}html[data-licht="buiten"] .hep-v{--i:#000;--b:#fff;--r:#000;--g:#fff}'
 +'.hep-v h2{margin:0;font-size:21px;line-height:1.25;color:var(--i)}.hep-v h3{margin:18px 0 8px;font-size:17px;color:var(--i)}.hep-v p{margin:6px 0;color:var(--i)}.hep-k{display:flex;justify-content:space-between;align-items:flex-start;gap:10px}.hep-x{flex:none;width:48px;height:48px;border-radius:50%;border:2px solid var(--r);background:var(--b);color:var(--i);font-size:20px;cursor:pointer}'
 +'.hep-r{display:grid;gap:8px}.hep-r.d{grid-template-columns:repeat(3,1fr)}.hep-r.v{grid-template-columns:repeat(2,1fr)}.hep-r button,.hep-b{min-height:56px;padding:8px;border:2px solid var(--r);border-radius:14px;background:var(--b);color:var(--i);font:600 16px/1.25 Inter,system-ui,sans-serif;cursor:pointer;text-align:center;touch-action:manipulation;overflow-wrap:anywhere}.hep-r button[aria-pressed="true"]{border-color:#1f5fbf;border-width:4px;background:#1f5fbf;color:#fff}html[data-licht="buiten"] .hep-r button[aria-pressed="true"]{background:#000;border-color:#000;color:#fff}'
 +'.hep-r button svg{display:block;width:100%;max-width:74px;height:auto;margin:0 auto 6px}.hep-r button small,.hep-b small{display:block;font-weight:500;font-size:13.5px;margin-top:2px}.hep-b{width:100%;margin-top:10px}.hep-onder{position:sticky;bottom:0;background:var(--b);display:flex;gap:8px;padding:12px 0 16px;margin-top:12px}.hep-onder .hep-b{margin:0}.hep-onder .k{background:#1f5fbf;border-color:#1f5fbf;color:#fff}html[data-licht="buiten"] .hep-onder .k{background:#000;border-color:#000}.hep-v button:focus-visible,.hep-meer:focus-visible,.hep-voet:focus-visible{outline:4px solid #f5b800;outline-offset:2px}'
 +'.hep-voet{min-height:48px;padding:8px 16px;border:2px solid #1d2433!important;border-radius:14px;background:#fff!important;color:#1d2433!important;font:600 16px/1.2 Inter,system-ui,sans-serif;cursor:pointer;margin:6px}'
 +'@media(prefers-reduced-motion:reduce){.hep-meer svg{transition:none}}';
D.head.appendChild(css);
var PIJL='<svg viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M5 9l7 7 7-7"/></svg>';
/* kleine plaatjes van het echte scherm: balk, film, drie knoppen, twee keuzes, de rest */
function plaatje(h){ var c='currentColor', r=function(x,y,w,hh,o){ return '<rect x="'+x+'" y="'+y+'" width="'+w+'" height="'+hh+'" rx="2" fill="'+c+'" opacity="'+(o||.35)+'"/>'; }, s='<rect x="1" y="1" width="58" height="88" rx="6" fill="none" stroke="'+c+'" stroke-width="2"/>';
 if(h==='rustig') s+=r(6,7,14,8)+r(23,7,14,8)+r(40,7,14,8)+r(6,20,48,22,.8)+r(6,47,48,10)+r(6,60,48,10)+r(18,76,24,6,.8);
 if(h==='gewoon') s+=r(6,7,10,7)+r(19,7,10,7)+r(32,7,10,7)+r(45,7,9,7)+r(6,18,48,18,.8)+r(6,40,14,12)+r(23,40,14,12)+r(40,40,14,12)+r(6,56,48,7)+r(6,66,48,7)+r(18,78,24,5,.8);
 if(h==='vol') s+=r(6,6,10,5)+r(19,6,10,5)+r(32,6,10,5)+r(45,6,9,5)+r(14,13,14,4)+r(31,13,14,4)+r(6,20,48,12,.8)+r(6,35,14,8)+r(23,35,14,8)+r(40,35,14,8)+r(6,46,48,5)+r(6,53,48,5)+r(6,61,48,7)+r(6,70,48,4)+r(6,77,10,6)+r(19,77,10,6)+r(32,77,10,6)+r(45,77,9,6);
 return '<svg viewBox="0 0 60 90" aria-hidden="true">'+s+'</svg>'; }
/* ---------- Meer ---------- */
var M=[];
function maakMeer(id,na,in_){ var a=D.querySelector(na); if(!a||D.getElementById(id)) return; var b=knop('hep-meer','',function(){ var open=H.hasAttribute('data-meer'); if(open) H.removeAttribute('data-meer'); else H.setAttribute('data-meer','1'); merk(); }); b.id=id; b.appendChild(el('span')); b.insertAdjacentHTML('beforeend',PIJL); if(in_) a.appendChild(b); else a.parentNode.insertBefore(b,a.nextSibling); M.push(b); }
function merk(){ var o=H.hasAttribute('data-meer'); M.forEach(function(b){ var s=t(o?'minder':'meer'); if(b.firstChild.textContent!==s) b.firstChild.textContent=s; b.setAttribute('aria-expanded',String(o)); }); }
/* ---------- balk ---------- */
var BK=['contactjump','zoekknop','snelset'], OUD={};
function balk(){ var aan=H.hasAttribute('data-scherm')&&P.nu().h!=='vol'; if(aan===H.classList.contains('hep-balk')) return; H.classList.toggle('hep-balk',aan);
 BK.forEach(function(i){ var e=D.getElementById(i); if(!e) return; if(OUD[i]===undefined) OUD[i]=e.getAttribute('style')||''; if(aan) e.removeAttribute('style'); else e.setAttribute('style',OUD[i]); }); }
var vorigePlek='';
function werkBij(){ if(!SITE) return; P.gate(taal()); var p=P.plek(); if(p!==vorigePlek){ vorigePlek=p; H.setAttribute('data-waar',p); H.removeAttribute('data-meer'); H.removeAttribute('data-contact'); } P.werk(); balk(); merk(); slot(p); }
/* vangnet: is de knop Meer niet te zien terwijl er iets achter staat, dan laten we alles zien */
function slot(p){ if(!H.hasAttribute('data-scherm')||P.nu().h==='vol'||H.hasAttribute('data-meer')) return; var m=D.getElementById(p==='thuis'?'hep-meer1':'hep-meer2'), b=D.querySelector(p==='thuis'?'#start3':'#bbar'); if(p!=='anders'&&b&&b.checkVisibility&&b.checkVisibility()&&!(m&&m.checkVisibility())) H.setAttribute('data-meer','1'); }
/* ---------- paneel ---------- */
var V=null, start=null, vanaf=null;
function rij(kop,naam,opties,klasse,uitleg){ var d=el('div'); d.appendChild(el('h3','',t(kop))); var r=el('div','hep-r '+klasse); r.setAttribute('role','group'); r.setAttribute('aria-label',t(kop)); opties.forEach(function(o){ var b=knop('','',function(){ var z={}; z[naam]=o.w; P.zet(z); teken(o.w); }); if(o.p) b.innerHTML=o.p; b.appendChild(el('span','',t(o.t))); if(o.u) b.appendChild(el('small','',t(o.u))); b.dataset.w=o.w; b.setAttribute('aria-pressed',String(P.nu()[naam]===o.w)); r.appendChild(b); }); d.appendChild(r); if(uitleg) d.appendChild(el('p','',t(uitleg))); return d; }
function teken(focus){ if(!V) return; var v=V.firstChild, y=v.scrollTop; v.textContent=''; var k=el('div','hep-k'), h=el('h2','',t('kop')); h.id='hep-kop'; k.appendChild(h); var x=knop('hep-x','✕',sluit); x.setAttribute('aria-label',t('dicht')); k.appendChild(x); v.appendChild(k); v.appendChild(el('p','',t('uit')));
 if(SITE) v.appendChild(rij('hoeveel','h',['rustig','gewoon','vol'].map(function(q){ return {w:q,t:q,p:plaatje(q)}; }),'d','hoeu'));
 v.appendChild(rij('letters','l',[0,1,2].map(function(q){ return {w:q,t:'l'+q}; }),'d'));
 v.appendChild(rij('licht','c',['auto','light','dark','buiten'].map(function(q){ return {w:q,t:q}; }),'v'));
 if(SITE&&window.__snelOpen){ var b=knop('hep-b',t('oud'),function(){ sluit(); window.__snelOpen(); }); b.appendChild(el('small','',t('oudu'))); v.appendChild(b); }
 var d=knop('hep-b',t('deel'),function(){ var u=P.link(), tk=t('deelt')+' '+u; if(navigator.share) navigator.share({text:tk}).catch(function(){}); else if(navigator.clipboard) navigator.clipboard.writeText(tk).then(function(){ d.firstChild.textContent=t('gekopieerd'); }).catch(function(){ open('https://wa.me/?text='+encodeURIComponent(tk),'_blank','noopener'); }); else open('https://wa.me/?text='+encodeURIComponent(tk),'_blank','noopener'); }); d.appendChild(el('small','',t('deelu'))); v.appendChild(d);
 var o=el('div','hep-onder'), tr=knop('hep-b',t('terug'),function(){ P.terug(start); teken(); }); o.appendChild(tr); o.appendChild(knop('hep-b k',t('klaar'),sluit)); v.appendChild(o); v.scrollTop=y;
 if(focus!==undefined){ var f=v.querySelector('[data-w="'+focus+'"]'); if(f) f.focus({preventScroll:true}); } }
function open_(){ if(!V){ V=el('div'); V.id='hep'; V.hidden=true; var v=el('div','hep-v'); v.setAttribute('role','dialog'); v.setAttribute('aria-modal','true'); v.setAttribute('aria-labelledby','hep-kop'); V.appendChild(v); V.addEventListener('click',function(e){ if(e.target===V) sluit(); }); D.body.appendChild(V);
  D.addEventListener('keydown',function(e){ if(!V||V.hidden) return; if(e.key==='Escape'){ e.preventDefault(); e.stopImmediatePropagation(); sluit(); } if(e.key==='Tab'){ var l=V.querySelectorAll('button'), a=l[0], z=l[l.length-1]; if(e.shiftKey&&D.activeElement===a){ e.preventDefault(); z.focus(); } else if(!e.shiftKey&&D.activeElement===z){ e.preventDefault(); a.focus(); } } },true); }
 start=P.foto(); vanaf=D.activeElement; V.hidden=false; V.firstChild.scrollTop=0; teken(); D.body.style.overflow='hidden'; V.querySelector('.hep-x').focus({preventScroll:true}); }
function sluit(){ if(!V||V.hidden) return; V.hidden=true; D.body.style.overflow=''; if(vanaf&&vanaf.focus) vanaf.focus({preventScroll:true}); werkBij(); }
/* ---------- een link met een andere stijl ---------- */
function linkVraag(){ var s=P.vraag&&P.vraag(); if(!s||!klaar()) return; V=null; var o=el('div'); o.id='hep'; var v=el('div','hep-v'); v.setAttribute('role','dialog'); v.setAttribute('aria-modal','true'); v.appendChild(el('h2','',t('vraag'))); v.appendChild(el('p','',t('vraagu'))); var r=el('div','hep-onder'); r.appendChild(knop('hep-b',t('nee'),function(){ o.remove(); })); r.appendChild(knop('hep-b k',t('ja'),function(){ P.stijl(s); o.remove(); werkBij(); })); v.appendChild(r); o.appendChild(v); D.body.appendChild(o); r.lastChild.focus(); }
/* ---------- aan de slag ---------- */
if(SITE){
 maakMeer('hep-meer1','.book>section.part'); maakMeer('hep-meer2','#bbar',1); werkBij();
 /* de knop Instellingen opent dit paneel; het oude paneel blijft bereikbaar */
 D.addEventListener('click',function(e){ var q=e.target&&e.target.closest?e.target.closest('#snelset,#contactjump'):null; if(!q) return; if(q.id==='contactjump'){ H.setAttribute('data-contact','1'); return; } if(!klaar()) return; e.preventDefault(); e.stopImmediatePropagation(); open_(); },true);
 D.addEventListener('click',function(){ setTimeout(werkBij,80); setTimeout(werkBij,360); },true); window.addEventListener('hashchange',werkBij); window.addEventListener('popstate',function(){ setTimeout(werkBij,60); }); P.bij(function(){ balk(); }); setInterval(werkBij,1500); setTimeout(linkVraag,1200);
} else {
 var zet=function(){ var f=D.querySelector('footer')||D.querySelector('main'); if(!f||!klaar()){ var w=D.getElementById('hep-voet'); if(w) w.hidden=true; return; } var b=D.getElementById('hep-voet'); if(!b){ b=knop('hep-voet',t('knop'),open_); b.id='hep-voet'; f.appendChild(b); } b.hidden=false; };
 zet(); D.addEventListener('click',function(){ setTimeout(zet,120); },true); setTimeout(linkVraag,1200);
}
window.HE_SCHERM={open:open_,sluit:sluit,bij:werkBij};
})();
