/* Eén knop 'Start' bovenaan elke losse pagina (John 25-12). Alleen als de pagina los openstaat (bv. via Google);
   binnen de site heeft het venster zijn eigen terugknop en verandert er niets. */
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
  stijl.textContent='#he-start{display:inline-flex;align-items:center;gap:8px;min-height:44px;padding:0 14px;box-sizing:border-box;background:#fff;color:#111;border:2.5px solid #111;border-radius:12px;box-shadow:2px 2px 0 #111;font:700 16px/1 system-ui,sans-serif;text-decoration:none;position:relative;z-index:60}#he-startrij{display:flex;justify-content:flex-start;padding:8px 10px;width:100%;box-sizing:border-box;flex:0 0 auto}.he-oud{display:none!important}';
  function ruim(){ Array.prototype.forEach.call(document.querySelectorAll('a[href]'),function(a){ if(isOud(a)) a.classList.add('he-oud'); }); }
  function zet(){
    if(document.getElementById('he-start')) return;
    document.head.appendChild(stijl);
    var rij=document.createElement('div'); rij.id='he-startrij';
    var a=document.createElement('a'); a.id='he-start'; a.href=adres();
    a.innerHTML='<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 11l9-8 9 8"/><path d="M5 10v10h14V10"/><path d="M10 20v-6h4v6"/></svg><span>Start</span>';
    a.addEventListener('click',function(){ a.href=adres(); });
    rij.appendChild(a); /* teaser en trailer: film vult het scherm, knop ligt in de lege rand erboven */
    if(document.getElementById('btn-back-site')) rij.style.cssText='position:absolute;top:0;left:0;width:auto;z-index:60';
    document.body.insertBefore(rij,document.body.firstChild);
    ruim(); new MutationObserver(ruim).observe(document.body,{childList:true,subtree:true});
  }
  if(document.readyState==='loading') document.addEventListener('DOMContentLoaded',zet); else zet();
})();
