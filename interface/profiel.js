/* Eén profiel voor de hele site (John 25-12-2026). Wordt als eerste geladen, op elke pagina, ook in een venster binnen de site.
   Alles blijft op dit toestel. Geen naam, leeftijd, plaats of antwoorden. Nieuw bestand: bestaande bestanden veranderen niet.
   Sleutel he_profiel_v1: h = hoeveel op één scherm, l = letters 0 1 2, c = licht, k = zelf gekozen. De oude sleutels he_lees_v1 en electraTheme blijven gelijk lopen. */
(function(){
'use strict';
if(window.HE_PROFIEL) return;
var D=document, H=D.documentElement, ME=D.currentScript, BASIS=new URL('./',ME&&ME.src||location.href).href, WORTEL=new URL('../',BASIS).href, V=(ME&&ME.src.split('?')[1])||'';
var PAD=location.href.slice(WORTEL.length).split(/[?#]/)[0].replace(/index\.html$/,''), DEEL=PAD===''?'site':/^3d\.html/.test(PAD)?'3d':PAD.split('/')[0];
if(/^(nl|en|og)$/.test(DEEL)) DEEL='kort';
var BINNEN=true; try{ BINNEN=window.self!==window.top; }catch(e){}
var HOEVEEL=['rustig','gewoon','vol'], LICHT=['auto','light','dark','buiten'];
/* De vier stijlen bestaan al. Hier krijgen ze ook een stand en letters. Eén plek om ze te veranderen. */
var STIJL={ kort:{h:'gewoon',l:0,lees:{l:'icoon',t:0,u:'kort'}}, beeld:{h:'gewoon',l:0,lees:{l:'knop',t:0,u:'gewoon'}}, rustig:{h:'rustig',l:1,lees:{l:'knop',t:1,u:'gewoon'}}, detail:{h:'vol',l:0,lees:{l:'icoon',t:0,u:'alles'}} };
var EERSTE='gewoon'; /* zo ziet iemand de site de eerste keer: rustig, gewoon of vol. John kiest. */
function lees(k){ try{ return JSON.parse(localStorage.getItem(k)); }catch(e){ return null; } }
function zet(k,v){ try{ localStorage.setItem(k,typeof v==='string'?v:JSON.stringify(v)); return true; }catch(e){ return false; } }
function tekst(k){ try{ return localStorage.getItem(k)||''; }catch(e){ return ''; } }
function haal(){
 var o=lees('he_profiel_v1'), z=lees('he_lees_v1')||{}, th=tekst('electraTheme'), p={v:1,h:EERSTE,l:0,c:'auto',k:0,d:0};
 if(o&&typeof o==='object'){ if(HOEVEEL.indexOf(o.h)>=0) p.h=o.h; if(o.l===1||o.l===2) p.l=o.l; if(LICHT.indexOf(o.c)>=0) p.c=o.c; p.k=o.k===1?1:0; p.d=o.d===1?1:0; }
 else if(STIJL[z.s]){ p.h=STIJL[z.s].h; p.k=1; }
 /* is er in de oude instellingen iets veranderd, dan wint dat */
 if(z.t===1&&p.l===0) p.l=1; if(z.t!==1&&p.l>0&&o) p.l=0;
 if(th==='dark'&&p.c!=='dark') p.c='dark'; if(th==='light'&&p.c!=='light'&&p.c!=='buiten') p.c='light'; if(!th&&(p.c==='light'||p.c==='dark')) p.c='auto';
 return p;
}
function stijlNu(){ var z=lees('he_lees_v1')||{}, s=STIJL[z.s]; return s&&s.h===P.h&&s.l===P.l?z.s:''; }
function seintje(k){ try{ window.dispatchEvent(new StorageEvent('storage',{key:k})); }catch(e){} }
function bewaar(){
 zet('he_profiel_v1',P); var z=lees('he_lees_v1')||{}; z.t=P.l?1:0; if(z.s&&STIJL[z.s]&&(STIJL[z.s].h!==P.h||STIJL[z.s].l!==P.l)) z.s=''; zet('he_lees_v1',z); seintje('he_lees_v1');
 try{ if(P.c==='auto') localStorage.removeItem('electraTheme'); else localStorage.setItem('electraTheme',P.c==='dark'?'dark':'light'); }catch(e){}
}
var P=haal(), mq=null; try{ mq=matchMedia('(prefers-color-scheme:dark)'); }catch(e){}
function donker(){ return P.c==='dark'||(P.c==='auto'&&!!(mq&&mq.matches)); }
var EIGEN=/^(lifestyle|runners)$/.test(DEEL); /* deze twee hebben een eigen keuze voor licht: die wint als iemand hem daar zelf zette */
function toon(){
 H.setAttribute('data-hoeveel',P.h); H.setAttribute('data-letters',String(P.l)); H.setAttribute('data-licht',P.c==='buiten'?'buiten':donker()?'donker':'licht'); H.setAttribute('data-deel',DEEL); H.setAttribute('data-data',P.d?'weinig':'gewoon');
 if(DEEL==='site'){ if(P.c==='auto') H.removeAttribute('data-theme'); else H.setAttribute('data-theme',P.c==='dark'?'dark':'light'); if(window.__themaVerf) try{ window.__themaVerf(); }catch(e){} }
 else if(EIGEN){ if(P.c!=='auto'&&!H.hasAttribute('data-theme')) H.setAttribute('data-theme',P.c==='dark'?'dark':'light'); }
 else if(/^(milieu|pan|kraam|ontwerp)$/.test(DEEL)){ H.setAttribute('data-d',donker()?'1':'0'); }
 if(DEEL!=='site'&&DEEL!=='film'&&DEEL!=='3d'&&!/^(wat-als|games|groove)$/.test(DEEL)) H.style.colorScheme=donker()?'dark':'light';
 luister.forEach(function(f){ try{ f(P); }catch(e){} });
}
var luister=[];
/* ---------- opmaak per onderdeel ---------- */
var S=[], z1=['','1.18','1.4'];
[1,2].forEach(function(n){
 var q='html[data-letters="'+n+'"]', z=z1[n];
 S.push(q+'[data-deel="meedoen"] main,'+q+'[data-deel="reizen"] main{zoom:'+(n===1?1:1.14)+'}');
 S.push(q+'[data-deel="bedrijven"] .kop>div,'+q+'[data-deel="bedrijven"] main,'+q+'[data-deel="milieu"] main,'+q+'[data-deel="pan"] main,'+q+'[data-deel="kraam"] main,'+q+'[data-deel="ontwerp"] main,'+q+'[data-deel="geefdoor"] main{zoom:'+(n===1?1.14:1.34)+'}');
 S.push(q+'[data-deel="workshops"] .wrap{zoom:'+z+'}');
 S.push(q+'[data-deel="lifestyle"] main,'+q+'[data-deel="runners"] main{zoom:'+(n===1?1.16:1.26)+'}');
 S.push(q+'[data-deel="milieu"] table,'+q+'[data-deel="milieu"] svg.pl{zoom:'+(n===1?.9:.76)+'}');
});
/* heel groot op de hoofdsite: snel.js kent alleen groot */
S.push('html[data-letters="2"].let-groot .book,html[data-letters="2"].let-groot #panelfocus>*:not(.focusbar):not(#kfocusbar),html[data-letters="2"].let-groot #sitekaart>*:not(.focusbar),html[data-letters="2"].let-groot #earncity>*:not(.focusbar){zoom:1.36}html[data-letters="2"].let-groot header .tools,html[data-letters="2"].let-groot .adtab,html[data-letters="2"].let-groot #kfocusbar,html[data-letters="2"].let-groot .book .focusbar{zoom:.74}');
/* in het Engels was dit blok smaller dan de rest */
S.push('html[data-deel="site"] #start3{width:100%;box-sizing:border-box}');
S.push('@media(max-width:430px){html[data-deel="site"].let-groot #filmbtn{gap:10px;padding:14px 37% 14px 12px}html[data-deel="site"].let-groot #filmbtn .fbeeld{width:36%}html[data-deel="site"].let-groot #filmbtn .fdoek{width:42px;height:42px}html[data-deel="site"][data-letters="2"] #filmbtn{padding:14px 12px}html[data-deel="site"][data-letters="2"] #filmbtn .fbeeld{display:none}}');
S.push('html[data-deel="site"] label.skown{display:block;max-width:100%}html[data-deel="site"] label.skown input{max-width:100%;box-sizing:border-box}');
/* weinig data: grote plaatjes pas na een tik */
S.push('html[data-data="weinig"] #filmbtn{padding-right:16px!important}html[data-data="weinig"] #filmbtn .fbeeld{display:none!important}.he-ld-btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;min-height:44px;padding:10px 16px;margin:6px 0;border:2px dashed var(--line,#64748b);border-radius:12px;background:var(--panel,#fff);color:var(--ink,#1d2433);font:600 15px/1.3 Inter,system-ui,sans-serif;cursor:pointer}.he-ld-gate{display:flex;flex-direction:column;align-items:center;justify-content:center;gap:12px;padding:24px 16px;text-align:center;min-height:220px;background:var(--panel,#fff);color:var(--ink,#1d2433);border-radius:16px}.he-ld-gate button{min-height:48px;padding:12px 20px;border:0;border-radius:14px;background:#1f5fbf;color:#fff;font:700 16px/1.25 Inter,system-ui,sans-serif;cursor:pointer}');
/* donker voor de pagina's die het nog niet kenden */
var dk='html[data-licht="donker"]';
['meedoen','reizen','bedrijven','geefdoor'].forEach(function(d){ var q=dk+'[data-deel="'+d+'"]';
 S.push(q+'{--ink:#f1efe8;--bg:#141a2c;--wit:#1f2740}'+q+' body{background:#141a2c;color:#f1efe8}'+q+' .k,'+q+' .d,'+q+' .vb,'+q+' .gz,'+q+' .zeg li,'+q+' .tl button{background:#1f2740;color:#f1efe8;border-color:#8fa3d9}'
 +q+' .k.geel,'+q+' .d.geel{background:#e0a019;color:#1d2433;border-color:#6b4700}'+q+' .k svg{color:#ffc93c}'+q+' .k.geel svg{color:#1d2433}'+q+' .let{background:#3a3115;color:#f1efe8}'+q+' footer{background:#0d1222;border-top:2px solid #8fa3d9}'+q+' footer a{background:#1f2740;color:#f1efe8;border:2px solid #8fa3d9}'+q+' .kop{background:#10334a}'+q+' .kop .tl button[aria-pressed=true]{background:#fff;color:#1d2433}'+q+' .tl button[aria-pressed=true]{background:#e0a019;color:#1d2433}'+q+' input,'+q+' textarea{background:#1f2740;color:#f1efe8;border-color:#8fa3d9}'); });
S.push(dk+'[data-deel="workshops"]{--bg:#1a1533;--paper:#251f45;--ink:#f6f0ff;--muted:#cfc6ea;--sun-deep:#ffd166}'+dk+'[data-deel="workshops"] body{background:#1a1533;color:#f6f0ff}'+dk+'[data-deel="workshops"] :is(.bar a,.bar .terug,.taalkeus,.ballon){background:#251f45;color:#f6f0ff}'+dk+'[data-deel="workshops"] .podium{filter:brightness(.86)}'+dk+'[data-deel="workshops"] .eerlijk{background:#251f45}'+dk+'[data-deel="workshops"] .tg.c6,'+dk+'[data-deel="workshops"] .tg.c6 *{color:#1d1533}');
S.push(dk+'[data-deel="site"] .he-screen-foot a{color:#c3cbe6!important}');
/* buiten in de zon: zwart op wit, dikke randen, geen grijs */
var bz='html[data-licht="buiten"]';
S.push(bz+'{--bg:#fff!important;--ink:#000!important;--panel:#fff!important;--muted:#000!important;--line:#000!important;--tekst:#000!important;--zacht:#000!important;--wit:#fff!important;--lijn:#000!important}'+bz+' body{background:#fff!important;color:#000!important}'
 +bz+'[data-deel="site"] #washwrap,'+bz+'[data-deel="site"] #washwrap .rbox,'+bz+'[data-deel="site"] #roledia{background:#fff!important;border-color:#000!important}'+bz+'[data-deel="site"] #washwrap :is(p,span,.ql,.note,li){color:#000!important}'
 +bz+'[data-deel="site"] #washwrap .opts button{background:#fff!important;color:#000!important;border:3px solid #000!important}'+bz+'[data-deel="site"] #washwrap .opts button[aria-pressed="true"]{background:#000!important;color:#fff!important}'
 +bz+'[data-deel="site"] #washwrap .btn{background:#fff!important;color:#000!important;border:3px solid #000!important}'+bz+'[data-deel="site"] #washwrap .btn.primary{background:#000!important;color:#fff!important}');
/* ---------- laptop: twee kolommen op het startscherm, grotere tekst en kortere regels bij Alle details. Werkt in elke taal ---------- */
S.push('@media(min-width:900px){html[data-deel="site"][data-waar="thuis"] body:not(.hf):not(.focuson) .book{max-width:1120px!important;display:grid;grid-template-columns:minmax(0,1.12fr) minmax(0,1fr);column-gap:30px!important;align-items:start}html[data-deel="site"][data-waar="thuis"] body:not(.hf):not(.focuson) .book>*,html[data-deel="site"][data-waar="thuis"] body:not(.hf):not(.focuson) .book>header>*{grid-column:1/-1;min-width:0}html[data-deel="site"][data-waar="thuis"] body:not(.hf):not(.focuson) #hecontact{margin-left:auto;margin-right:auto;align-self:center}'
 +['#start3','#intro'].map(function(k){ return 'html[data-deel="site"][data-waar="thuis"] body:not(.hf):not(.focuson) .book>'+k; }).join(',')+'{grid-column:1!important;width:100%;max-width:none!important;margin:18px 0 0!important}'
 +['section.part','#workwrap'].map(function(k){ return 'html[data-deel="site"][data-waar="thuis"] body:not(.hf):not(.focuson) .book>'+k; }).join(',')+'{grid-column:2!important;max-width:none!important;box-sizing:border-box;margin-top:18px!important}'
 /* 0.412 (John 27-12): wie vaker komt, kreeg blokken links, midden en rechts door elkaar. Vaste plek: links film en taken, rechts Stap 1 met Mijn werkplek eronder, de rest in het midden op één breedte */
 +(function(){ var t='html[data-deel="site"][data-waar="thuis"] body:not(.hf):not(.focuson) .book', k=function(l){ return l.map(function(x){ return t+'>'+x; }).join(','); };
  return t+'{grid-auto-flow:row dense}'+k(['header>*','#start3','#intro','section.part','#workwrap','#voorjou','#stijlkaart','#pasaan'])+'{order:-1}'
   +k(['#start3'])+'{grid-row-end:span 2}'+k(['#workwrap'])+'{width:100%}'+k(['#workwrap>*','#workwrap #workbtn'])+'{width:100%!important;max-width:none!important;box-sizing:border-box;justify-content:center}'
   +k(['#voorjou','#stijlkaart','#pasaan'])+'{width:100%;max-width:560px!important;margin:18px auto 0!important;box-sizing:border-box}'; })()
 +'html[data-letters="0"][data-deel="site"]:not(.let-groot) #panelfocus>*:not(.focusbar):not(#kfocusbar),html[data-letters="0"][data-deel="site"]:not(.let-groot) body.kfocus #johnview{zoom:1.16}}');
/* ---------- startscherm en Rondkijken: wat zie je in welke stand ----------
   Alles blijft bestaan en staat achter de knop Meer. Hier staat de hele indeling, op één plek. */
var RANG={ thuis:{ gewoon:['#themaseg','#intro','#workwrap','#hecontact'], rustig:['#themaseg','#zoekknop','#hskies','#start3 .rij','#intro','#workwrap','#hecontact'] },
 rond:{ gewoon:['#story7btn','#tryoutbtn','#bi-geef','#bi-part','#bi-workshops','#bi-spel','#bi-reset'], rustig:['#story7btn','#tryoutbtn','#bi-pan','#bi-john','#mtegels','#bi-prijs','#bi-faq','#bi-geef','#bi-part','#bi-werk','#bi-workshops','#bi-spel','#bi-kaart','#bi-reset'] } };
Object.keys(RANG).forEach(function(w){ Object.keys(RANG[w]).forEach(function(h){ RANG[w][h].forEach(function(k){
 S.push('html[data-scherm="1"][data-hoeveel="'+h+'"][data-waar="'+w+'"]:not([data-meer])'+(k==='#workwrap'?':not([data-werk])':'')+(k==='#hecontact'?':not([data-contact])':'')+' .book '+k+'{display:none!important}'); }); }); });
var css=D.createElement('style'); css.id='he-profiel-css'; css.textContent=S.join('\n'); (D.head||H).appendChild(css);
/* ---------- een link met een stijl erin: ?stijl=rustig. Voor iedereen in een groep gelijk, nooit per persoon ---------- */
var VRAAG='';
(function(){ var q; try{ q=new URLSearchParams(location.search); }catch(e){ return; } var s=q.get('stijl'); if(s===null) return; q.delete('stijl');
 try{ history.replaceState(history.state,'',location.pathname+(q.toString()?'?'+q:'')+location.hash); }catch(e){}
 var z=/^z-(rustig|gewoon|vol)-([012])-(auto|light|dark|buiten)$/.exec(s); if(!STIJL[s]&&!z) return;
 if(P.k) VRAAG=s; else { neem(s); P.k=0; zet('he_profiel_v1',P); try{ sessionStorage.setItem('he_stijl_link',s); }catch(e){} }
})();
function neem(s){ var z=/^z-(rustig|gewoon|vol)-([012])-(auto|light|dark|buiten)$/.exec(s); if(STIJL[s]){ var d=STIJL[s]; P.h=d.h; P.l=d.l; var e=lees('he_lees_v1')||{}; e.l=d.lees.l; e.t=d.lees.t; e.u=d.lees.u; e.s=s; if(e.q===undefined) e.q=1; zet('he_lees_v1',e); } else if(z){ P.h=z[1]; P.l=+z[2]; P.c=z[3]; } P.k=1; bewaar(); toon(); }
function spaarBeeld(root){
 if(!P.d) return;
 var L={nl:'Laad plaatje',en:'Load image',fr:'Charger l’image',es:'Cargar imagen',sw:'Pakia picha'};
 var lg=(H.lang||'en').slice(0,2); var lbl=L[lg]||L.en;
 (root||D).querySelectorAll('img[src]').forEach(function(im){
  if(im.dataset.heLdDone||im.closest('#filmbtn')) return;
  var src=im.getAttribute('src')||''; if(!src||/^data:/.test(src)||/icon-/.test(src)) return;
  var w=parseInt(im.getAttribute('width')||'0',10)||im.naturalWidth||0;
  if(w>0&&w<120) return;
  im.dataset.heLdSrc=src; im.dataset.heLdDone='1'; im.removeAttribute('src'); im.hidden=true;
  var b=D.createElement('button'); b.type='button'; b.className='he-ld-btn'; b.textContent=lbl;
  b.onclick=function(e){ e.preventDefault(); e.stopPropagation(); im.setAttribute('src',im.dataset.heLdSrc); im.hidden=false; b.remove(); };
  if(im.parentNode) im.parentNode.insertBefore(b,im);
 });
}
window.HE_PROFIEL={ deel:DEEL, binnen:BINNEN, stijlen:Object.keys(STIJL), basis:BASIS, wortel:WORTEL,
 nu:function(){ return {h:P.h,l:P.l,c:P.c,k:P.k,d:P.d,s:stijlNu()}; },
 weinig:function(){ return P.d===1; },
 spaarBeeld:spaarBeeld,
 zet:function(o){ if(HOEVEEL.indexOf(o.h)>=0) P.h=o.h; if(o.l===0||o.l===1||o.l===2) P.l=o.l; if(LICHT.indexOf(o.c)>=0) P.c=o.c; if(o.d===0||o.d===1) P.d=o.d; P.k=1; bewaar(); toon(); },
 stijl:neem, vraag:function(){ var v=VRAAG; VRAAG=''; return v; }, bij:function(f){ luister.push(f); f(P); },
 terug:function(a){ P={v:1,h:a.p.h,l:a.p.l,c:a.p.c,k:a.p.k,d:a.p.d?1:0}; zet('he_profiel_v1',P); zet('he_lees_v1',a.z||{}); seintje('he_lees_v1'); try{ if(P.c==='auto') localStorage.removeItem('electraTheme'); else localStorage.setItem('electraTheme',P.c==='dark'?'dark':'light'); }catch(e){} toon(); },
 foto:function(){ return {p:{h:P.h,l:P.l,c:P.c,k:P.k,d:P.d},z:lees('he_lees_v1')}; },
 link:function(){ var s=stijlNu(); return 'https://happyelectra.africa/?stijl='+(s||'z-'+P.h+'-'+P.l+'-'+P.c); } };
if(D.readyState==='loading') D.addEventListener('DOMContentLoaded',function(){ spaarBeeld(D); }); else spaarBeeld(D);
/* de standen werken alleen in een taal waarvan de teksten klaar zijn (nu Nederlands, Engels en Frans). In de andere talen blijft het scherm zoals het was */
var TALEN=['nl','en','fr'], stuk=false;
function plek(){ var h=location.hash.replace(/^#\/?/,''); return h===''?'thuis':h==='look-around'?'rond':'anders'; }
function gate(l){ if(window.HE_SCHERM) stuk=false; var a=DEEL==='site'&&!BINNEN&&!stuk&&TALEN.indexOf(l)>=0; if(a) H.setAttribute('data-scherm','1'); else H.removeAttribute('data-scherm'); return a; }
function werk(){ var q=lees('wash_q'); if((Array.isArray(q)&&q.length)||tekst('wash_visitor_code')) H.setAttribute('data-werk','1'); }
if(DEEL==='site'){ H.setAttribute('data-waar',plek()); werk(); var _l=''; try{ _l=new URLSearchParams(location.search).get('lang')||''; }catch(e){} _l=_l||tekst('he_lang'); if(!_l) try{ /* eerste keer: dezelfde keuze als de site, de taal van de telefoon */ _l=[].slice.call(navigator.languages||[navigator.language]).map(function(x){ x=String(x).slice(0,2).toLowerCase(); return x==='ak'?'tw':x; }).filter(function(x){ return /^(en|es|fr|nl|su|sw|tw)$/.test(x); })[0]||'en'; }catch(e){ _l='en'; } gate(_l); }
HE_PROFIEL.gate=gate; HE_PROFIEL.talen=TALEN; HE_PROFIEL.plek=plek; HE_PROFIEL.werk=werk;
toon();
if(mq&&mq.addEventListener) mq.addEventListener('change',function(){ if(P.c==='auto') toon(); });
window.addEventListener('storage',function(e){ if(!e.isTrusted) return; if(e.key==='he_profiel_v1'||e.key==='he_lees_v1'||e.key==='electraTheme'){ P=haal(); toon(); } });
/* Leefstijl en Hardlopers halen data-theme weg als hun eigen stand op automatisch staat: dan geldt het profiel */
if(EIGEN) new MutationObserver(function(){ if(P.c!=='auto'&&!H.hasAttribute('data-theme')) H.setAttribute('data-theme',P.c==='dark'?'dark':'light'); }).observe(H,{attributes:true,attributeFilter:['data-theme']});
if(/^(milieu|pan|kraam|ontwerp)$/.test(DEEL)) new MutationObserver(function(){ var w=donker()?'1':'0'; if(P.c!=='auto'&&H.getAttribute('data-d')!==w) H.setAttribute('data-d',w); }).observe(H,{attributes:true,attributeFilter:['data-d']});
/* de oude knoppen (Licht, Donker, het oude paneel, de vraag Hoe lees je graag) blijven werken: na een tik lezen we opnieuw */
var VS=(lees('he_lees_v1')||{}).s||'';
if(DEEL==='site') D.addEventListener('click',function(){ setTimeout(function(){ var oud=JSON.stringify(P), s=(lees('he_lees_v1')||{}).s||'', n=haal(); if(s!==VS&&STIJL[s]&&(s!=='')){ n.h=STIJL[s].h; n.l=STIJL[s].l; n.k=1; } VS=s; if(JSON.stringify(n)!==oud){ P=n; zet('he_profiel_v1',P); toon(); } },30); },true);
/* ook na het allereerste bezoek zonder internet te gebruiken: is de offline-opslag net klaar, dan halen we onze bestanden nog één keer op */
if(DEEL==='site'&&!BINNEN&&navigator.serviceWorker&&!navigator.serviceWorker.controller) navigator.serviceWorker.addEventListener('controllerchange',function(){ ['profiel.js','scherm.js','hulp.js','oppad.js'].forEach(function(n){ fetch(BASIS+n+(V?'?'+V:'')).catch(function(){}); }); },{once:true});
/* de andere delen laden pas als de pagina staat */
function laad(n){ var s=D.createElement('script'); s.src=BASIS+n+(V?'?'+V:''); s.async=false; if(n==='scherm.js') s.onerror=function(){ stuk=true; H.removeAttribute('data-scherm'); }; D.head.appendChild(s); }
if(DEEL==='site'&&!BINNEN){ var klaar=function(){ /* schakelaars in modules.js: standen en oppad */
  var mod=function(k){ return !window.heMod||window.heMod(k); }; if(mod('oppad')){ laad('hulp.js'); laad('oppad.js'); } if(!mod('standen')){ stuk=true; H.removeAttribute('data-scherm'); return; } laad('scherm.js'); setTimeout(function(){ if(!window.HE_SCHERM){ stuk=true; H.removeAttribute('data-scherm'); } },8000); }; if(D.readyState==='loading') D.addEventListener('DOMContentLoaded',klaar); else klaar(); }
else if(!BINNEN&&/^(meedoen|bedrijven|milieu|pan|kraam|ontwerp|reizen|geefdoor|workshops)$/.test(DEEL)){ if(D.readyState==='loading') D.addEventListener('DOMContentLoaded',function(){ laad('scherm.js'); }); else laad('scherm.js'); }
})();
