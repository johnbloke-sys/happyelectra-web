/* 0.330 (verzoek John 23-12): instellingen en eigen snelknoppen. De bezoeker kiest zelf hooguit 4 knoppen; zonder keuze is er niets te zien.
   Alles staat alleen op dit toestel (he_snel_v1). Niet in beeld bij spellen, film, 3D, tijdens het typen of in een venster binnen de site. */
(function(){
'use strict';
try{ if(window.self!==window.top) return; }catch(e){ return; }
var BASIS=(function(){ var s=document.currentScript||document.querySelector('script[src*="snel.js"]'); return new URL('./',(s&&s.src)||new URL('../x',location.href).href).href; })();
var PAD=location.pathname, HIER=/\/lifestyle\//.test(PAD)?'eten':/\/runners\//.test(PAD)?'lopen':/\/workshops\//.test(PAD)?'work':/\/beheer\//.test(PAD)?'map':'site';
function lees(){ var o=null; try{ o=JSON.parse(localStorage.getItem('he_snel_v1')); }catch(e){} o=o&&typeof o==='object'?o:{}; return {k:(Array.isArray(o.k)?o.k:[]).filter(function(x){return IT[x]}).slice(0,4),v:o.v==='rond'?'rond':'balk'}; }
function bewaar(){ try{ localStorage.setItem('he_snel_v1',JSON.stringify(ST)); }catch(e){} }
function taal(){ var l=''; try{ l=(HIER==='site'&&window.curUILang&&window.curUILang())||(HIER==='map'?'nl':'')||document.documentElement.lang||localStorage.getItem('he_lang')||''; }catch(e){} l=String(l).slice(0,2); return l==='su'?'fr':({nl:1,en:1,fr:1,sw:1,es:1}[l]?l:'en'); }
function rauw(){ var l=''; try{ l=(HIER==='site'&&window.curUILang&&window.curUILang())||localStorage.getItem('he_lang')||''; }catch(e){} return encodeURIComponent(l||taal()); }
function i(p){ return '<svg viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">'+p+'</svg>'; }
var TAND='<svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" stroke="currentColor" stroke-width="1" stroke-linejoin="round" fill-rule="evenodd" d="M10.2 4.8L10.4 1.8L13.6 1.8L13.8 4.8L15.8 5.7L18.0 3.6L20.4 6.0L18.3 8.2L19.2 10.2L22.2 10.4L22.2 13.6L19.2 13.8L18.3 15.8L20.4 18.0L18.0 20.4L15.8 18.3L13.8 19.2L13.6 22.2L10.4 22.2L10.2 19.2L8.2 18.3L6.0 20.4L3.6 18.0L5.7 15.8L4.8 13.8L1.8 13.6L1.8 10.4L4.8 10.2L5.7 8.2L3.6 6.0L6.0 3.6L8.2 5.7zM12 8.4a3.600 3.600 0 1 0 0 7.200 3.600 3.600 0 0 0 0-7.200z"/></svg>';
var STER=i('<path d="M12 3.500l2.600 5.300 5.900.9-4.300 4.100 1 5.800-5.200-2.700-5.200 2.700 1-5.800-4.300-4.100 5.900-.9z"/>');
/* u = eigen pagina, r = scherm op de startpagina */
var IT={
 start:{r:'',n:['Start','Home','Accueil','Mwanzo','Inicio'],s:i('<path d="M3.500 11.500L12 4l8.500 7.500M6 10v9.500h12V10"/>')},
 eten:{u:'lifestyle/',n:['Leefstijl','Lifestyle','Mode de vie','Mtindo wa maisha','Estilo de vida'],s:i('<path d="M7 3v7a2.500 2.500 0 0 0 5 0V3M9.500 12.500V21M17 21v-8c-2 0-2.500-2-2.500-4.500S16 3.500 17 3.500z"/>')},
 geld:{r:'earn',n:['Verdienen','Earn','Gagner','Pata pesa','Ganar'],s:i('<circle cx="12" cy="12" r="9"/><path d="M12 8v8"/>')},
 rond:{r:'look-around',n:['Rondkijken','Look around','Découvrir','Tazama','Explorar'],s:i('<path d="M2 12s3.600-6.500 10-6.500S22 12 22 12s-3.600 6.500-10 6.500S2 12 2 12z"/><circle cx="12" cy="12" r="2.800"/>')},
 spel:{r:'relax',n:['Spelen','Play','Jouer','Cheza','Jugar'],s:i('<path d="M7 7h10a5 5 0 0 1 5 5.500c0 3-1.200 5.500-3 5.500-1.700 0-2.300-2.500-4-2.500H9c-1.700 0-2.300 2.500-4 2.500-1.800 0-3-2.500-3-5.500A5 5 0 0 1 7 7z"/><path d="M8 10.500v3M6.500 12h3"/>')},
 film:{r:'film',n:['Film','Film','Film','Filamu','Película'],s:i('<path d="M6 4l13 8-13 8z"/>')},
 werk:{r:'my-workspace',n:['Werkplek','Workspace','Mon espace','Kazi yangu','Mi espacio'],s:i('<rect x="4" y="4" width="16" height="16" rx="3"/><path d="M8 12.500l2.700 2.700L16 9.500"/>')},
 work:{u:'workshops/',n:['Workshops','Workshops','Ateliers','Warsha','Talleres'],s:i('<path d="M14.500 5.500a4 4 0 0 0-5 5L3.500 16.500a2.100 2.100 0 0 0 3 3l6-6a4 4 0 0 0 5-5l-2.500 2.500-2.500-2.500z"/>')},
 lopen:{u:'runners/',n:['Hardlopers','Runners','Coureurs','Wakimbiaji','Corredores'],s:i('<circle cx="15" cy="4.500" r="1.800"/><path d="M8 9l4-2 3 3 3 .5M12 7l-2 6 4 2.500-1 5M10 13l-2 3H4.500"/>')},
 drie:{r:'3d',n:['3D','3D','3D','3D','3D'],s:i('<path d="M12 3l8 4.500v9L12 21l-8-4.500v-9zM4 7.500l8 4.500 8-4.500M12 12v9"/>')},
 prijs:{r:'prices',n:['Prijzen','Prices','Prix','Bei','Precios'],s:i('<path d="M4 4h7l9 9-7 7-9-9z"/><circle cx="8.500" cy="8.500" r="1"/>')},
 map:{u:'beheer/',n:['Werkmap','Team login','Équipe','Timu','Equipo'],s:i('<rect x="5" y="10.500" width="14" height="10" rx="2"/><path d="M8 10.500V7.500a4 4 0 0 1 8 0v3"/>')}
};
var LANG={
 zorg:['Instellingen','Settings','Réglages','Mipangilio','Ajustes'],
 kop:['Jouw snelknoppen','Your quick buttons','Vos boutons rapides','Vitufe vyako vya haraka','Tus botones rápidos'],
 uit:['Kies hooguit 4 knoppen. Ze staan onderaan je scherm, zodat je er met één tik bent. Bij een spel of film zijn ze weg.','Choose up to 4 buttons. They stay at the bottom of your screen, one tap away. They disappear during a game or film.','Choisissez 4 boutons au maximum. Ils restent en bas de l’écran, à un geste. Ils disparaissent pendant un jeu ou un film.','Chagua hadi vitufe 4. Vinakaa chini ya skrini yako, kwa mguso mmoja. Havionekani wakati wa mchezo au filamu.','Elige hasta 4 botones. Se quedan abajo en la pantalla, a un toque. Desaparecen durante un juego o una película.'],
 vorm:['Hoe wil je ze zien?','How do you want to see them?','Comment voulez-vous les voir ?','Ungependa kuviona vipi?','¿Cómo quieres verlos?'],
 balk:['Altijd in beeld','Always visible','Toujours visibles','Vionekane daima','Siempre visibles'],
 rond:['Achter één knop','Behind one button','Derrière un seul bouton','Nyuma ya kitufe kimoja','Detrás de un botón'],
 klaar:['Klaar','Done','Terminé','Tayari','Listo'],
 leeg:['Haal alles weg','Remove all','Tout enlever','Ondoa vyote','Quitar todo'],
 vol:['Je hebt er al 4. Haal er eerst één weg.','You already have 4. Remove one first.','Vous en avez déjà 4. Enlevez-en un d’abord.','Tayari una 4. Ondoa kimoja kwanza.','Ya tienes 4. Quita uno primero.'],
 slot:['met wachtwoord','with password','avec mot de passe','kwa nenosiri','con contraseña'],
 toon:['Toon snelknoppen','Show quick buttons','Afficher les boutons rapides','Onyesha vitufe vya haraka','Mostrar botones rápidos'],
 dicht:['Verberg snelknoppen','Hide quick buttons','Masquer les boutons rapides','Ficha vitufe vya haraka','Ocultar botones rápidos'],
 lz:['Voorlezen','Reading aloud','Lecture à voix haute','Kusomewa','Lectura en voz alta'],
 lzicoon:['Klein teken','Small icon','Petite icône','Alama ndogo','Icono pequeño'],
 lzknop:['Knop met tekst','Button with text','Bouton avec texte','Kitufe chenye maandishi','Botón con texto'],
 lzuit:['Uit','Off','Désactivé','Zima','Desactivado'],
 vr:['Korte vraag onder een hoofdstuk','Short question below a chapter','Petite question sous un chapitre','Swali fupi chini ya sura','Pregunta corta bajo un capítulo'],
 vr1:['Laat zien','Show','Afficher','Onyesha','Mostrar'],
 vr0:['Verberg','Hide','Masquer','Ficha','Ocultar'],
 toestel:['Je keuze blijft op dit toestel.','Your choice stays on this device.','Votre choix reste sur cet appareil.','Chaguo lako linabaki kwenye kifaa hiki.','Tu elección se queda en este dispositivo.']
};
var N={nl:0,en:1,fr:2,sw:3,es:4};
function T(k){ return LANG[k][N[taal()]]; }
function naam(k){ return IT[k].n[N[taal()]]; }
/* 0.332 (John 23-12): de bezoeker kiest zelf hoe hij leest. he_lees_v1: l = icoon, knop of uit; q = 0: geen vragen onder een hoofdstuk */
function leesL(){ var o=null; try{ o=JSON.parse(localStorage.getItem('he_lees_v1')); }catch(e){} o=o&&typeof o==='object'?o:{}; return {l:({knop:1,uit:1}[o.l]?o.l:'icoon'),q:o.q===0?0:1}; }
var LZ=leesL();
function zetL(){ var h=document.documentElement; ['icoon','knop','uit'].forEach(function(x){ h.classList.toggle('lees-'+x,LZ.l===x); }); h.classList.toggle('vraag-uit',!LZ.q); }
zetL();
var ST=lees(), open=false, balk=null, vak=null, typ=false, vorig='';
var css=document.createElement('style');
css.textContent='#snelbalk{position:fixed;left:0;right:0;bottom:0;z-index:900;display:flex;justify-content:center;gap:4px;padding:5px 6px calc(5px + env(safe-area-inset-bottom));background:#1b2350;border-top:2px solid #e0a019;font:700 11.5px/1.15 system-ui,-apple-system,"Segoe UI",Roboto,sans-serif}'
+'#snelbalk[hidden],#snelvak[hidden]{display:none!important}'
+'#snelbalk button{all:unset;box-sizing:border-box;flex:1 1 0;max-width:120px;min-width:0;min-height:50px;padding:4px 2px;border-radius:10px;color:#fff;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:3px;text-align:center;cursor:pointer;overflow-wrap:anywhere;-webkit-tap-highlight-color:transparent}'
+'#snelbalk button svg{width:22px;height:22px;color:#ffc93c;flex:none}#snelbalk button[aria-current]{background:#34407e}#snelbalk button.kl{flex:0 0 46px}'
+'#snelbalk button:focus-visible,#snelvak button:focus-visible{outline:3px solid #ffc93c;outline-offset:1px}'
+'#snelbalk.rond{left:auto;right:10px;border:2px solid #e0a019;border-radius:18px;padding:4px;max-width:calc(100vw - 20px)}#snelbalk.rond:not(.toe){left:10px}#snelbalk.rond.toe{border-radius:50%}#snelbalk.rond.toe button{width:48px;min-width:48px;min-height:48px;flex:none}'
+'#snelvak{position:fixed;inset:0;z-index:100000;overflow:auto;background:#fdfbf5;color:#1d2433;font:500 17px/1.45 system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;padding:16px 14px calc(24px + env(safe-area-inset-bottom))}#snelvak>div{max-width:560px;margin:0 auto}'
+'#snelvak h2{font:800 23px/1.2 system-ui,sans-serif;margin:4px 0 14px;color:inherit}#snelvak h3{font:800 18px/1.25 system-ui,sans-serif;margin:18px 0 6px;color:inherit}#snelvak p{margin:0 0 10px;color:inherit;font-size:16px;max-width:none}'
+'#snelvak .sr{display:grid;grid-template-columns:1fr 1fr;gap:8px}#snelvak button{all:unset;box-sizing:border-box;min-height:52px;padding:8px 10px;border:2px solid #9aa3bd;border-radius:12px;background:#fff;color:#1d2433;font:700 15px/1.2 system-ui,sans-serif;display:flex;align-items:center;gap:9px;cursor:pointer;min-width:0;overflow-wrap:anywhere}'
+'#snelvak button svg{width:24px;height:24px;flex:none;color:#a06a00}#snelvak button small{display:block;font-weight:500;font-size:13px}#snelvak button[aria-pressed="true"]{background:#1b2350;border-color:#1b2350;color:#fff}#snelvak button[aria-pressed="true"] svg{color:#ffc93c}'
+'#snelvak .kl2{display:flex;flex-wrap:wrap;gap:8px;margin-top:20px}#snelvak .kl2 button{justify-content:center;flex:1 1 150px}#snelvak .kl2 .geel{background:#e0a019;border-color:#7a5200}#snelvak .let{min-height:24px;font-weight:700;color:#a3271b;margin:8px 0 0}'
+'html.snelaan #panelfocus,html.snelaan #earncity{padding-bottom:84px!important}'
+'html.lees-uit .tts-wrap{display:none!important}'
+'html.lees-icoon .tts-wrap:not(.active) .tts-spd{display:none!important}html.lees-icoon .tts-wrap:not(.active) .tts-btn:not([data-all]){font-size:0!important;gap:0!important;width:44px!important;min-width:44px!important;padding:0!important;justify-content:center;border-color:transparent!important;background:transparent!important;color:var(--muted,#566070)!important;box-shadow:none!important}html.lees-icoon .tts-wrap:not(.active) .tts-btn:not([data-all]) .hico{width:20px!important;height:20px!important}html.lees-icoon .tts-keuze:not(.active){margin:0!important}'
+'#snelset svg{width:20px;height:20px;color:var(--sun,#e0a019);flex:none}'
+'[data-theme="dark"] #snelvak{background:#12183a;color:#f3f4fb}[data-theme="dark"] #snelvak .let{color:#ffb4a8}';
document.head.appendChild(css);

function ga(k){
 var d=IT[k]; if(k===HIER&&k!=='site'){ window.scrollTo(0,0); return; }
 if(d.u!==undefined){ location.href=BASIS+d.u+(k==='map'?'':'?lang='+rauw()); return; }
 var R=window.__heRouter;
 if(HIER==='site'&&R){ if(!d.r){ if(R.cur()) R.goHome(); window.scrollTo(0,0); } else if(R.cur()!==d.r) R.ga(d.r); setTimeout(teken,80); return; }
 location.href=BASIS+'?lang='+rauw()+(d.r?'#'+d.r:'');
}
function knop(h,f,c,a){ var b=document.createElement('button'); b.type='button'; b.innerHTML=h; if(c) b.className=c; if(a) b.setAttribute('aria-label',a); b.addEventListener('click',f); return b; }
/* onderste vaste balk van de pagina zelf: dan komen onze knoppen erboven, achter één knop */
function navHoogte(){ var n=document.querySelector('#nav,nav.nav'); if(!n||n.hidden) return 0; var s=getComputedStyle(n); if(s.position!=='fixed'||s.display==='none') return 0; var r=n.getBoundingClientRect(); return r.bottom>=innerHeight-4?Math.round(r.height):0; }
function weg(){
 if(typ||!ST.k.length||(vak&&!vak.hidden)||document.fullscreenElement) return true;
 if(HIER==='site'){ var eb=document.getElementById('escapebox'); return (eb&&!eb.hidden)||!!document.querySelector('#film-overlay,#tryout-overlay,#d3ov,#wsov,#ls-overlay,#hl-overlay,#groove-overlay,#bouwspel-overlay,#bdm-overlay,#sdr-overlay,#kfk-overlay')||/^(film|relax|festival|3d)(\/|$)/.test((window.__heRouter&&window.__heRouter.cur())||''); }
 var h=document.documentElement,b=document.body; if(getComputedStyle(b).overflowY==='hidden'||getComputedStyle(h).overflowY==='hidden') return true;
 return !!document.querySelector('.schrijf,dialog[open],.mpbar,#px,#mx,[aria-modal="true"]:not([hidden])');
}
function teken(){
 var s=document.getElementById('snelset'); if(s&&s.dataset.l!==taal()){ s.dataset.l=taal(); s.innerHTML=TAND+'<span>'+T('zorg')+'</span>'; s.onclick=toonVak; }
 var nh=navHoogte(), rond=ST.v==='rond'||nh>0, cur=HIER==='site'&&window.__heRouter?(window.__heRouter.cur()||''):'', hide=weg(), sig=[taal(),ST.k.join(),rond,open,nh,cur,hide].join('|');
 if(sig===vorig) return; vorig=sig;
 if(!balk){ balk=document.createElement('nav'); balk.id='snelbalk'; document.body.appendChild(balk); }
 balk.hidden=hide; balk.setAttribute('aria-label',T('kop')); balk.className=rond?'rond'+(open?'':' toe'):''; balk.style.bottom=rond?(nh+10)+'px':'0'; balk.style.zIndex=nh?6:HIER==='site'?99000:900; document.documentElement.classList.toggle('snelaan',!hide&&!rond);
 balk.textContent='';
 if(rond&&!open){ var o=knop(STER,function(){ open=true; teken(); },'',T('toon')); o.setAttribute('aria-expanded','false'); balk.appendChild(o); }
 else{ ST.k.forEach(function(k){ var b=knop(IT[k].s+'<span>'+naam(k)+'</span>',function(){ open=false; ga(k); teken(); }); if(k===HIER||(HIER==='site'&&IT[k].r===cur)) b.setAttribute('aria-current','page'); balk.appendChild(b); });
  balk.appendChild(rond?knop('<span style="font-size:20px">✕</span>',function(){ open=false; teken(); },'kl',T('dicht')):knop(TAND,toonVak,'kl',T('zorg'))); }
 document.body.style.paddingBottom=!hide&&!rond?'74px':'';
}
function vulVak(let1){
 var d=document.createElement('div'); d.innerHTML='<h2 tabindex="-1">'+T('zorg')+'</h2><h3 style="margin-top:0">'+T('kop')+'</h3><p>'+T('uit')+'</p>';
 var r=document.createElement('div'); r.className='sr'; Object.keys(IT).forEach(function(k){ var b=knop(IT[k].s+'<span>'+naam(k)+(k==='map'?'<small>'+T('slot')+'</small>':'')+'</span>',function(){ var p=ST.k.indexOf(k),m=''; if(p>=0) ST.k.splice(p,1); else if(ST.k.length>=4) m=T('vol'); else ST.k.push(k); bewaar(); vulVak(m); var q=vak.querySelector('[data-k="'+k+'"]'); if(q) q.focus({preventScroll:true}); }); b.dataset.k=k; b.setAttribute('aria-pressed',String(ST.k.indexOf(k)>=0)); r.appendChild(b); }); d.appendChild(r);
 var l=document.createElement('p'); l.className='let'; l.setAttribute('role','status'); l.textContent=let1||''; d.appendChild(l);
 var h=document.createElement('h3'); h.style.marginTop='4px'; h.textContent=T('vorm'); d.appendChild(h);
 var v=document.createElement('div'); v.className='sr'; ['balk','rond'].forEach(function(x){ var b=knop('<span>'+T(x)+'</span>',function(){ ST.v=x; bewaar(); vulVak(); }); b.setAttribute('aria-pressed',String(ST.v===x)); v.appendChild(b); }); d.appendChild(v);
 if(HIER==='site'){ [['lz','l',['icoon','knop','uit'],function(x){return T('lz'+x)}],['vr','q',[1,0],function(x){return T('vr'+x)}]].forEach(function(g){ var h2=document.createElement('h3'); h2.textContent=T(g[0]); d.appendChild(h2); var r2=document.createElement('div'); r2.className='sr'; g[2].forEach(function(x){ var b=knop('<span>'+g[3](x)+'</span>',function(){ LZ[g[1]]=x; try{ localStorage.setItem('he_lees_v1',JSON.stringify(LZ)); }catch(e){} zetL(); vulVak(); var q=vak.querySelector('[data-g="'+g[1]+x+'"]'); if(q) q.focus({preventScroll:true}); }); b.dataset.g=g[1]+x; b.setAttribute('aria-pressed',String(LZ[g[1]]===x)); r2.appendChild(b); }); d.appendChild(r2); }); }
 var p=document.createElement('p'); p.style.marginTop='12px'; p.textContent=T('toestel'); d.appendChild(p);
 var a=document.createElement('div'); a.className='kl2'; a.appendChild(knop(T('klaar'),sluit,'geel')); a.appendChild(knop(T('leeg'),function(){ ST.k=[]; bewaar(); vulVak(); })); d.appendChild(a);
 var y=vak.scrollTop; vak.textContent=''; vak.appendChild(d); vak.scrollTop=y;
}
function toonVak(){
 if(!vak){ vak=document.createElement('div'); vak.id='snelvak'; vak.setAttribute('role','dialog'); vak.setAttribute('aria-modal','true'); vak.hidden=true; document.body.appendChild(vak); }
 vak.setAttribute('aria-label',T('zorg')); vulVak(); vak.hidden=false; vak.scrollTop=0; document.documentElement.style.overflow='hidden'; teken();
 try{ history.pushState(Object.assign({},history.state,{snel:1}),'',location.href); }catch(e){}
 var h=vak.querySelector('h2'); if(h) h.focus({preventScroll:true});
}
function dicht(){ if(!vak||vak.hidden) return false; vak.hidden=true; document.documentElement.style.overflow=''; teken(); var s=document.getElementById('snelset'); if(s) s.focus({preventScroll:true}); return true; }
function sluit(){ if(history.state&&history.state.snel) history.back(); else dicht(); }
/* terugknop van de telefoon: sluit alleen dit scherm, de pagina eronder blijft staan */
window.addEventListener('popstate',function(e){ if(vak&&!vak.hidden){ e.stopImmediatePropagation(); dicht(); } },true);
document.addEventListener('keydown',function(e){ if(e.key==='Escape'&&vak&&!vak.hidden) sluit(); });
document.addEventListener('focusin',function(e){ typ=/^(INPUT|TEXTAREA|SELECT)$/.test(e.target.tagName)&&!/^(checkbox|radio|range|button|submit)$/.test(e.target.type||''); teken(); });
document.addEventListener('focusout',function(){ typ=false; setTimeout(teken,120); });
document.addEventListener('click',function(){ setTimeout(teken,60); setTimeout(teken,360); },true);
window.addEventListener('hashchange',function(){ setTimeout(teken,60); }); window.addEventListener('resize',teken);
window.addEventListener('storage',function(e){ if(e.key==='he_lees_v1'){ LZ=leesL(); zetL(); } if(e.key==='he_snel_v1'){ ST=lees(); teken(); } });
window.__snelOpen=toonVak;
setInterval(function(){ if(!document.hidden) teken(); },700); teken(); setTimeout(teken,400);
})();
