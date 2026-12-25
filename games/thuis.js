/* Huisje naar de startpagina (John 25-12): alleen in de spellen, en alleen als het spel los openstaat (bv. via Google).
   Binnen de site staat het spel in een venster met een eigen terugknop. */
(function(){
  'use strict';
  if(window.parent && window.parent!==window) return;
  function ga(){
    var q=new URLSearchParams(location.search).get('lang');
    try{ q=q||localStorage.getItem('he_lang'); }catch(_){}
    var u=location.protocol==='file:'?'../index.html':'../';
    return q?u+'?lang='+encodeURIComponent(q):u;
  }
  function zet(){
    if(document.getElementById('he-thuis')) return;
    var a=document.createElement('a'); a.id='he-thuis'; a.href=ga(); a.setAttribute('aria-label','Start'); a.title='Start';
    a.innerHTML='<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#111" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 11l9-8 9 8"/><path d="M5 10v10h14V10"/><path d="M10 20v-6h4v6"/></svg>';
    a.style.cssText='flex:0 0 auto;width:36px;height:36px;box-sizing:border-box;display:inline-flex;align-items:center;justify-content:center;background:#fff;border:2.5px solid #111;border-radius:9px;box-shadow:2px 2px 0 #111;margin-right:8px;vertical-align:middle;z-index:50';
    a.addEventListener('click',function(){ a.href=ga(); });
    var kop=document.querySelector('.bdm-header,.kfk-header,.sdr-header'), menu=document.getElementById('sStart'), beat=document.getElementById('gameTitle');
    if(kop){
      kop.insertBefore(a,kop.firstChild);
      var t=a.nextElementSibling, s=kop.lastElementChild;
      if(s&&s!==t){ s.style.marginLeft='auto'; s.style.flex='0 0 auto'; }
      if(window.innerWidth<340){ var o=kop.querySelector('[class$="-offline"]'); if(o) o.style.display='none'; }
      if(t){ t.style.minWidth='0'; t.style.flex='0 1 auto'; t.style.marginRight='6px';
        var n=t.querySelector('[class$="-title"]')||t; n.style.whiteSpace='normal'; n.style.lineHeight='1.1'; n.style.fontSize='12px'; n.style.maxWidth='100px'; n.style.textAlign='center'; }
    } else if(menu){ /* Filehelden: alleen op het beginscherm, zodat het nooit over het spel heen ligt */
      a.style.position='fixed'; a.style.left='10px'; a.style.top='calc(10px + env(safe-area-inset-top,0px))'; menu.appendChild(a);
    } else if(beat){
      beat.parentNode.insertBefore(a,beat);
    }
  }
  if(document.readyState==='loading') document.addEventListener('DOMContentLoaded',zet); else zet();
})();
