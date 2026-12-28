/* Losse films zonder tekst. Bij minder beweging blijft elk beeld drie seconden staan. */
window.heFilmSpeler=function(audio,knop,taal,teken,duur){
  const rust=matchMedia('(prefers-reduced-motion: reduce)');
  const opnieuw=({nl:'Opnieuw',fr:'Revoir',es:'Volver a ver',sw:'Tazama tena',su:'Revoir'})[taal]||'Replay';
  const tekst=document.createElement('span'), icoon=knop.querySelector('svg');
  tekst.textContent=opnieuw;
  tekst.style.cssText='font:bold 16px system-ui;max-width:90px';
  tekst.hidden=true;
  knop.append(tekst);
  audio.addEventListener('ended',()=>{
    icoon.style.display='none';
    tekst.hidden=false;
    knop.setAttribute('aria-label',opnieuw);
  });
  audio.addEventListener('play',()=>{
    icoon.style.display='';
    tekst.hidden=true;
  });
  let vorige=-1;
  return function(){
    const t=audio.currentTime;
    const beeld=rust.matches?Math.min(duur-0.8,Math.floor(t/3)*3+1.5):t;
    if(beeld!==vorige) teken(beeld);
    vorige=beeld;
  };
};
