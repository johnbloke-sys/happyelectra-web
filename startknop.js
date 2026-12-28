/* Eén knop 'Start' bovenaan elke losse pagina (John 25-12). Alleen als de pagina los openstaat (bv. via Google);
   binnen de site heeft het venster zijn eigen terugknop en verandert er niets. */
/* 0.398 (John 26-12): huisje en knop in onze eigen stijl, net als de knoppen bovenaan het startscherm */
(function(){
  'use strict';
  if(window.parent && window.parent!==window) return;
  var basis=new URL('./',document.currentScript.src).href;
  var OUD='#d3homelink,#naarsite,#site,#fH,#btn-back-site,a.sitelink,#hlTerug';
  function adres(){
    var q=new URLSearchParams(location.search).get('lang');
    try{ q=q||localStorage.getItem('he_lang'); }catch(_){}
    var u=basis+(location.protocol==='file:'?'index.html':'');
    return q?u+'?lang='+encodeURIComponent(q):u;
  }
  function isOud(a){
    if(a.id==='he-start') return false;
    if(a.matches(OUD)) return true;
    return /^\s*(◀\s*)?(Hele website|Whole website|Hi Happy Electra|Naar de site|Start|Terug|Back)\s*$/i.test(a.textContent||'')
      && /^(\.\.\/|\/|index\.html)([?#].*)?$/.test(a.getAttribute('href')||'');
  }
  var stijl=document.createElement('style');
  stijl.textContent='#he-start{display:inline-flex;align-items:center;gap:8px;min-height:48px;padding:0 16px;box-sizing:border-box;background:#fff;color:#1d2340;border:1px solid #9aa7b8;border-radius:14px;font:600 15px/1 system-ui,sans-serif;text-decoration:none;position:relative;z-index:60}#he-startrij{display:flex;justify-content:flex-start;padding:8px 10px;width:100%;box-sizing:border-box;flex:0 0 auto}.he-oud{display:none!important}';
  function ruim(){ Array.prototype.forEach.call(document.querySelectorAll('a[href]'),function(a){ if(isOud(a)) a.classList.add('he-oud'); }); }
  function lijn(){
    var rij=document.getElementById('he-startrij');
    if(!rij || document.getElementById('btn-back-site')) return;
    if(getComputedStyle(rij).position==='fixed') return;
    var el=document.querySelector('main, #app, .wrap, .book, .page, article');
    if(!el) return;
    var r=el.getBoundingClientRect();
    if(r.width>0 && r.width<window.innerWidth-40 && r.left>16){
      var pl=parseFloat(getComputedStyle(el).paddingLeft)||0;
      rij.style.paddingLeft=Math.max(10,Math.round(r.left+pl))+'px';
    } else {
      rij.style.paddingLeft='';
    }
  }
  function zet(){
    if(document.getElementById('he-start')) return;
    document.head.appendChild(stijl);
    var rij=document.createElement('div'); rij.id='he-startrij';
    var a=document.createElement('a'); a.id='he-start'; a.href=adres();
    a.innerHTML='<svg width="24" height="24" viewBox="0 0 24 24" fill="#e0a019" aria-hidden="true"><path d="M11.1 3.300a1.400 1.400 0 0 1 1.800 0l8.300 7.100a1 1 0 0 1-.65 1.760H19V19.500A1.500 1.500 0 0 1 17.500 21H14.300V15.500a1 1 0 0 0-1-1h-2.600a1 1 0 0 0-1 1V21H6.500A1.500 1.500 0 0 1 5 19.500V12.160H3.450a1 1 0 0 1-.65-1.760z"/></svg><span>Start</span>';
    a.addEventListener('click',function(){ a.href=adres(); });
    rij.appendChild(a); /* teaser en trailer: film vult het scherm, knop ligt in de lege rand erboven */
    if(document.getElementById('btn-back-site')) rij.style.cssText='position:absolute;top:0;left:0;width:auto;z-index:60';
    document.body.insertBefore(rij,document.body.firstChild);
    ruim(); new MutationObserver(function(){ ruim(); lijn(); }).observe(document.body,{childList:true,subtree:true});
    lijn(); window.addEventListener('resize',lijn); window.addEventListener('load',lijn);
    if(window.requestAnimationFrame) requestAnimationFrame(lijn);
  }
  if(document.readyState==='loading') document.addEventListener('DOMContentLoaded',zet); else zet();
})();
