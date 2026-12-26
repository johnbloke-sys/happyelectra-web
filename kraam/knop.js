/* Module kraam (John 25-12-2026): laat de weg zien naar kraam/ op drie plekken: koken (eerste scherm), koken na het antwoord 'Ik kook voor klanten' (boven de volgende vraag), en de prijslijst.
   Verandert geen vraag, antwoord of bedrag. Uit te zetten in modules.js. Alleen Nederlands tot de vertaalronde. */
(function(){
'use strict';
var ID='kraamknop';
function aan(){ return document.documentElement.lang==='nl'&&(!window.heMod||window.heMod('kraam')); }
function ziet(e){ return !!(e&&e.offsetParent!==null&&e.getClientRects().length); }
function knop(t,k){ var a=document.createElement('a'); a.id=ID; a.href='kraam/'; a.textContent=t; a.dataset.plek=k;
 a.style.cssText='display:flex;align-items:center;justify-content:center;text-align:center;min-height:52px;margin:14px 0;padding:10px 16px;border:2px solid #6b4700;border-radius:14px;background:#e0a019;color:#1d2433;font-weight:700;font-size:17px;line-height:1.3;text-decoration:none'; return a; }
/* leest alleen (schrijft nooit) het antwoord op 'Wie ben jij?' bij koken */
function klanten(){ try{ var st=JSON.parse(localStorage.getItem('wash_st')||'{}'); return !!st&&st.blok==='koken'&&!!st.a&&st.a['23.9']===2; }catch(e){ return false; } }
function zoek(t){ return [].filter.call(document.querySelectorAll('button'),function(b){ return b.textContent.trim().indexOf(t)===0&&ziet(b); })[0]; }
function kijk(){ var oud=document.getElementById(ID), h=location.hash, plek=null, na=null, b;
 if(aan()&&/^#cooking/.test(h)){ if((b=zoek('Verder naar de vragen'))){ plek='start'; na=b; } else if(klanten()&&(b=[].filter.call(document.querySelectorAll('h2'),function(x){ return x.textContent.trim()==='Koken op stroom'&&ziet(x); })[0])){ plek='klanten'; na=b; } }
 else if(aan()&&/^#prices/.test(h)){ b=[].filter.call(document.querySelectorAll('table.pricetab'),ziet).pop(); if(b){ plek='prijs'; na=b; } }
 if(oud&&oud.dataset.plek===plek&&oud.previousElementSibling===na) return; if(oud) oud.remove(); if(!na) return;
 na.insertAdjacentElement('afterend',knop(plek==='klanten'?'Reken uit wat het jouw kraam oplevert ▶':'Verkoop je eten, of wil je beginnen? ▶',plek)); }
function straks(){ [60,350,900].forEach(function(t){ setTimeout(kijk,t); }); }
document.addEventListener('click',straks,true); window.addEventListener('hashchange',straks); window.addEventListener('load',straks); straks();
})();
