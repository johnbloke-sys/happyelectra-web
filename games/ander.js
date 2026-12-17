/* ander.js (0.259, John 17-12): knop 'Ander spel spelen' naast 'Opnieuw' zodra een spel klaar is. Gaat terug naar de lijst met spellen. */
(function(){
  'use strict';
  var T={nl:'Ander spel spelen',en:'Play another game',fr:'Jouer à un autre jeu',es:'Jugar a otro juego',sw:'Cheza mchezo mwingine',tw:'Di agorɔ foforɔ',su:'Tulun gbɛtɛ raba'};
  function taal(){ var l=''; try{ l=new URLSearchParams(location.search).get('lang')||window.__LANG||localStorage.getItem('he_lang')||''; }catch(_){} return String(l||document.documentElement.lang||'nl').slice(0,2); }
  function ga(){ if(window.parent&&window.parent!==window) window.parent.postMessage({type:'he-ander-spel'},location.origin); else location.href=(/\/games\//.test(location.pathname)?'../':'./')+'?lang='+taal()+'#relax'; }
  window.heAnderSpel={ tekst:function(){ return T[taal()]||T.en; }, ga:ga };
  function klaar(){
    [['bdm-play-btn','bdm-btn'],['sdr-jump-btn','sdr-btn'],['kfk-launch-btn','kfk-btn']].forEach(function(x){
      var b=document.getElementById(x[0]); if(!b) return;
      var a=document.createElement('button'); a.type='button'; a.id='ander-spel'; a.className=x[1]; a.textContent=window.heAnderSpel.tekst(); a.hidden=true; a.style.cssText='min-height:44px'; a.onclick=ga;
      if(x[0]==='kfk-launch-btn'){ a.style.gridColumn='1 / -1'; b.parentNode.appendChild(a); } else b.insertAdjacentElement('afterend',a); /* flipper: LINKS en RECHTS blijven op hun plek */
      function kijk(){ a.hidden=!/^\s*↻/.test(b.textContent); a.style.display=a.hidden?'none':''; }
      new MutationObserver(kijk).observe(b,{childList:true,characterData:true,subtree:true}); kijk();
    });
  }
  if(document.readyState==='loading') document.addEventListener('DOMContentLoaded',klaar); else klaar();
})();
